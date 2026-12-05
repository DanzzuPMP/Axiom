<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace Axiom\Java\Network;

use pmmp\thread\ThreadSafeArray;
use pocketmine\snooze\SleeperNotifier;
use pocketmine\thread\log\ThreadSafeLogger;
use pocketmine\thread\Thread;
use Throwable;
use function array_filter;
use function chr;
use function count;
use function explode;
use function fclose;
use function feof;
use function fread;
use function fwrite;
use function max;
use function microtime;
use function ord;
use function pack;
use function stream_select;
use function stream_set_blocking;
use function stream_socket_accept;
use function stream_socket_get_name;
use function stream_socket_server;
use function str_starts_with;
use function strrpos;
use function substr;
use function unpack;
use const STREAM_SERVER_BIND;
use const STREAM_SERVER_LISTEN;

final class JavaSocketThread extends Thread{

	public const IPC_TO_MAIN_OPEN = 1;
	public const IPC_TO_MAIN_PACKET = 2;
	public const IPC_TO_MAIN_CLOSE = 3;
	public const IPC_TO_MAIN_LEGACY_PING = 4;
	public const IPC_TO_MAIN_SHIELD = 5;

	public const IPC_TO_THREAD_SEND = 1;
	public const IPC_TO_THREAD_COMPRESS = 2;
	public const IPC_TO_THREAD_ENCRYPT = 3;
	public const IPC_TO_THREAD_CLOSE = 4;
	public const IPC_TO_THREAD_SEND_RAW_CLOSE = 5;
	public const IPC_TO_THREAD_SHIELD_CONFIG = 6;
	public const IPC_TO_THREAD_BLOCK_IP = 7;
	public const IPC_TO_THREAD_UNBLOCK_IP = 8;

	private string $bindIp;
	private int $port;
	private ThreadSafeLogger $logger;
	private SleeperNotifier $notifier;
	private ThreadSafeArray $toMainQueue;
	private ThreadSafeArray $toThreadQueue;
	private bool $shutdown = false;
	private string $startupError = "";

	private bool $shieldEnabled = true;
	private int $maxConnsPerIp = 10;
	private int $maxConnsPer10s = 24;
	private float $handshakeTimeout = 12.0;
	private int $maxPacketsPerSec = 240;

	public function __construct(string $bindIp, int $port, ThreadSafeLogger $logger, SleeperNotifier $notifier){
		$this->bindIp = $bindIp;
		$this->port = $port;
		$this->logger = $logger;
		$this->notifier = $notifier;
		$this->toMainQueue = new ThreadSafeArray();
		$this->toThreadQueue = new ThreadSafeArray();
	}

	public function getStartupError() : string{
		return $this->startupError;
	}

	public function shutdown() : void{
		$this->shutdown = true;
	}

	public function isShutdownRequested() : bool{
		return $this->shutdown;
	}

	public function pushSend(int $sessionId, int $packetId, string $payload) : void{
		$this->toThreadQueue[] = chr(self::IPC_TO_THREAD_SEND) . pack("NN", $sessionId, $packetId) . $payload;
	}

	public function pushCompress(int $sessionId, int $threshold) : void{
		$this->toThreadQueue[] = chr(self::IPC_TO_THREAD_COMPRESS) . pack("NN", $sessionId, $threshold & 0xffffffff);
	}

	public function pushEncrypt(int $sessionId, string $sharedSecret) : void{
		$this->toThreadQueue[] = chr(self::IPC_TO_THREAD_ENCRYPT) . pack("N", $sessionId) . $sharedSecret;
	}

	public function pushClose(int $sessionId, string $reason) : void{
		$this->toThreadQueue[] = chr(self::IPC_TO_THREAD_CLOSE) . pack("N", $sessionId) . $reason;
	}

	public function pushRawAndClose(int $sessionId, string $rawBytes, string $reason = "Legacy ping") : void{
		$this->toThreadQueue[] = chr(self::IPC_TO_THREAD_SEND_RAW_CLOSE) . pack("NN", $sessionId, \strlen($rawBytes)) . $rawBytes . $reason;
	}

	public function pushShieldConfig(bool $enabled, int $maxConnsPerIp, int $maxConnsPer10s, float $handshakeTimeout, int $maxPacketsPerSec) : void{
		$payload = ($enabled ? "1" : "0") . "," . $maxConnsPerIp . "," . $maxConnsPer10s . "," . $handshakeTimeout . "," . $maxPacketsPerSec;
		$this->toThreadQueue[] = chr(self::IPC_TO_THREAD_SHIELD_CONFIG) . pack("N", 0) . $payload;
	}

	public function pushBlockIp(string $ip, int $seconds) : void{
		$this->toThreadQueue[] = chr(self::IPC_TO_THREAD_BLOCK_IP) . pack("N", 0) . $ip . "|" . $seconds;
	}

	public function pushUnblockIp(string $ip) : void{
		$this->toThreadQueue[] = chr(self::IPC_TO_THREAD_UNBLOCK_IP) . pack("N", 0) . $ip;
	}

	public function popToMain() : ?string{
		return $this->toMainQueue->shift();
	}

	protected function onRun() : void{
		$server = @stream_socket_server(
			"tcp://{$this->bindIp}:{$this->port}",
			$errno,
			$errstr,
			STREAM_SERVER_BIND | STREAM_SERVER_LISTEN
		);
		if($server === false){
			$this->startupError = "Failed to bind Java TCP listener on {$this->bindIp}:{$this->port}: [$errno] $errstr";
			$this->notifier->wakeupSleeper();
			return;
		}
		@stream_set_blocking($server, false);

		$nextId = 1;
		/** @var array<int, array{sock: resource, ip: string, port: int, rx: string, tx: string, compress: int, cipher: ?JavaCipher, seenBytes: bool, closingAfterFlush: bool, closeReason: string, acceptedAt: float, pktWindowStart: int, pktCount: int}> */
		$clients = [];
		/** @var array<string, float> */
		$blockedIps = [];
		/** @var array<string, array{float, int}> */
		$connWindows = [];
		/** @var array<string, int> */
		$shieldCounts = [];
		$lastSweepAt = microtime(true);

		while(!$this->shutdown){
			$this->drainMainCommands($clients, $blockedIps);
			$now = microtime(true);
			if(($now - $lastSweepAt) >= 1.5){
				$lastSweepAt = $now;
				$this->sweepShieldAndSlowloris($clients, $blockedIps, $connWindows, $shieldCounts, $now);
			}

			$read = [$server];
			$write = [];
			$except = null;
			$sockToId = [];

			foreach($clients as $id => $client){
				$sock = $client["sock"];
				$sockKey = (int) $sock;
				$sockToId[$sockKey] = $id;
				if(!$client["closingAfterFlush"]){
					$read[] = $sock;
				}
				if($client["tx"] !== ""){
					$write[] = $sock;
				}
			}

			$selectTimeoutUs = $this->toThreadQueue->count() > 0 ? 0 : 1500;
			$ready = @stream_select($read, $write, $except, 0, $selectTimeoutUs);
			if($ready === false){
				continue;
			}

			foreach($read as $sock){
				if($sock === $server){
					while(true){
						$accepted = @stream_socket_accept($server, 0);
						if($accepted === false){
							break;
						}
						@stream_set_blocking($accepted, false);
						\Axiom\Java\JavaInterface::enableTcpNoDelay($accepted);
						$peer = @stream_socket_get_name($accepted, true) ?: "0.0.0.0:0";
						$colonPos = strrpos($peer, ":");
						$ip = $colonPos !== false ? substr($peer, 0, $colonPos) : $peer;
						$port = $colonPos !== false ? (int) substr($peer, $colonPos + 1) : 0;

						if($this->shieldEnabled && !self::isLocalIp($ip)){
							$blockExp = $blockedIps[$ip] ?? null;
							if($blockExp !== null && $blockExp > $now){
								@fclose($accepted);
								continue;
							}
							$activeFromIp = 0;
							foreach($clients as $existing){
								if($existing["ip"] === $ip){
									++$activeFromIp;
								}
							}
							if($activeFromIp >= $this->maxConnsPerIp){
								@fclose($accepted);
								$this->queueShieldMitigation($shieldCounts, "JAVA_CONN_CAP", $ip, true);
								continue;
							}
							$cw = $connWindows[$ip] ?? [$now, 0];
							if(($now - $cw[0]) > 10.0){
								$cw = [$now, 0];
							}
							++$cw[1];
							if(count($connWindows) >= 4096){
								$connWindows = [];
							}
							$connWindows[$ip] = $cw;
							if($cw[1] > $this->maxConnsPer10s){
								@fclose($accepted);
								$this->queueShieldMitigation($shieldCounts, "JAVA_CONN_FLOOD", $ip, $cw[1] === $this->maxConnsPer10s + 1);
								continue;
							}
						}

						$id = $nextId++;
						$clients[$id] = [
							"sock" => $accepted,
							"ip" => $ip,
							"port" => $port,
							"rx" => "",
							"tx" => "",
							"compress" => -1,
							"cipher" => null,
							"seenBytes" => false,
							"closingAfterFlush" => false,
							"closeReason" => "",
							"acceptedAt" => $now,
							"pktWindowStart" => (int) $now,
							"pktCount" => 0
						];
						$this->notifyOpen($id, $ip, $port);
					}
					continue;
				}

				$id = $sockToId[(int) $sock] ?? null;
				if($id === null || !isset($clients[$id])){
					continue;
				}

				$chunk = @fread($sock, 65536);
				if($chunk === "" || $chunk === false){
					if(@feof($sock)){
						$this->dropClient($clients, $id, "Connection reset by peer");
					}
					continue;
				}

				$this->handleIncomingBytes($clients, $id, $chunk, $shieldCounts);
			}

			foreach($write as $sock){
				$id = $sockToId[(int) $sock] ?? null;
				if($id === null || !isset($clients[$id])){
					continue;
				}
				$tx = $clients[$id]["tx"];
				if($tx === ""){
					continue;
				}
				$written = @fwrite($sock, $tx);
				if($written === false){
					$this->dropClient($clients, $id, "Socket write error");
					continue;
				}
				$clients[$id]["tx"] = substr($tx, $written);
				if($clients[$id]["tx"] === "" && $clients[$id]["closingAfterFlush"]){
					$reason = $clients[$id]["closeReason"];
					$this->dropClient($clients, $id, $reason);
				}
			}
		}

		foreach($clients as $id => $client){
			@fclose($client["sock"]);
		}
		@fclose($server);
	}

	private function drainMainCommands(array &$clients, array &$blockedIps) : void{
		while(($cmd = $this->toThreadQueue->shift()) !== null){
			$op = ord($cmd[0]);
			$id = unpack("N", substr($cmd, 1, 4))[1];

			if($op === self::IPC_TO_THREAD_SHIELD_CONFIG){
				$parts = explode(",", substr($cmd, 5));
				if(count($parts) >= 5){
					$this->shieldEnabled = $parts[0] === "1";
					$this->maxConnsPerIp = max(2, (int) $parts[1]);
					$this->maxConnsPer10s = max(3, (int) $parts[2]);
					$this->handshakeTimeout = max(2.0, (float) $parts[3]);
					$this->maxPacketsPerSec = max(40, (int) $parts[4]);
				}
				continue;
			}elseif($op === self::IPC_TO_THREAD_BLOCK_IP){
				$parts = explode("|", substr($cmd, 5), 2);
				$ip = $parts[0] ?? "";
				$sec = max(1, (int) ($parts[1] ?? 120));
				if($ip !== "" && !self::isLocalIp($ip)){
					if(count($blockedIps) >= 4096){
						$blockedIps = [];
					}
					$blockedIps[$ip] = microtime(true) + $sec;
					foreach($clients as $cid => $c){
						if($c["ip"] === $ip){
							$this->dropClient($clients, $cid, "Blocked by Axiom Shield");
						}
					}
				}
				continue;
			}elseif($op === self::IPC_TO_THREAD_UNBLOCK_IP){
				unset($blockedIps[substr($cmd, 5)]);
				continue;
			}

			if(!isset($clients[$id])){
				continue;
			}

			if($op === self::IPC_TO_THREAD_SEND){
				$packetId = unpack("N", substr($cmd, 5, 4))[1];
				$payload = substr($cmd, 9);
				try{
					$clients[$id]["tx"] .= JavaFrameCodec::encodeFrame(
						$packetId,
						$payload,
						$clients[$id]["compress"],
						$clients[$id]["cipher"]
					);
				}catch(Throwable $e){
					$this->dropClient($clients, $id, $e->getMessage());
				}
			}elseif($op === self::IPC_TO_THREAD_COMPRESS){
				$rawThreshold = unpack("N", substr($cmd, 5, 4))[1];
				$threshold = $rawThreshold >= 0x80000000 ? $rawThreshold - 0x100000000 : $rawThreshold;
				$clients[$id]["compress"] = $threshold;
			}elseif($op === self::IPC_TO_THREAD_ENCRYPT){
				$secret = substr($cmd, 5, 16);
				$clients[$id]["cipher"] = new JavaCipher($secret);
			}elseif($op === self::IPC_TO_THREAD_CLOSE){
				$reason = substr($cmd, 5);
				if($clients[$id]["tx"] !== ""){
					$clients[$id]["closingAfterFlush"] = true;
					$clients[$id]["closeReason"] = $reason;
				}else{
					$this->dropClient($clients, $id, $reason);
				}
			}elseif($op === self::IPC_TO_THREAD_SEND_RAW_CLOSE){
				$rawLen = unpack("N", substr($cmd, 5, 4))[1];
				$rawBytes = substr($cmd, 9, $rawLen);
				$reason = substr($cmd, 9 + $rawLen);
				$clients[$id]["tx"] .= $rawBytes;
				$clients[$id]["closingAfterFlush"] = true;
				$clients[$id]["closeReason"] = $reason;
			}
		}
	}

	private function handleIncomingBytes(array &$clients, int $id, string $chunk, array &$shieldCounts) : void{
		$client = &$clients[$id];
		$ip = $client["ip"];
		$droppedForFlood = false;
		JavaFrameCodec::consumeIncoming(
			$client,
			$chunk,
			function(int $packetId, string $payload) use (&$clients, $id, $ip, &$shieldCounts, &$droppedForFlood) : void{
				if($droppedForFlood || !isset($clients[$id])){
					return;
				}
				if($this->shieldEnabled && !self::isLocalIp($ip)){
					$sec = (int) microtime(true);
					if($sec !== $clients[$id]["pktWindowStart"]){
						$clients[$id]["pktWindowStart"] = $sec;
						$clients[$id]["pktCount"] = 0;
					}
					if(++$clients[$id]["pktCount"] > $this->maxPacketsPerSec){
						$droppedForFlood = true;
						$this->queueShieldMitigation($shieldCounts, "JAVA_PPS_FLOOD", $ip, true);
						$this->dropClient($clients, $id, "Packet rate limit exceeded");
						return;
					}
				}
				$this->notifyPacket($id, $packetId, $payload);
			},
			function() use ($id) : void{
				$this->notifyLegacyPing($id);
			},
			function(string $reason) use (&$clients, $id, $ip, &$shieldCounts) : void{
				if($this->shieldEnabled && !self::isLocalIp($ip)){
					$this->queueShieldMitigation($shieldCounts, "JAVA_MALFORMED_FRAME", $ip, true);
				}
				$this->dropClient($clients, $id, $reason);
			}
		);
	}

	private function sweepShieldAndSlowloris(array &$clients, array &$blockedIps, array &$connWindows, array &$shieldCounts, float $now) : void{
		if($this->shieldEnabled){
			foreach($clients as $cid => $c){
				if(!$c["seenBytes"] && ($now - $c["acceptedAt"]) > $this->handshakeTimeout && !self::isLocalIp($c["ip"])){
					$this->queueShieldMitigation($shieldCounts, "JAVA_SLOWLORIS", $c["ip"], true);
					$this->dropClient($clients, $cid, "Handshake timeout");
				}
			}
			$blockedIps = array_filter($blockedIps, static fn(float $exp) => $exp > $now);
			$connWindows = array_filter($connWindows, static fn(array $w) => ($now - $w[0]) <= 15.0);
		}
		if($shieldCounts !== []){
			foreach($shieldCounts as $key => $count){
				$this->toMainQueue[] = chr(self::IPC_TO_MAIN_SHIELD) . pack("N", $count) . $key;
			}
			$shieldCounts = [];
			$this->notifier->wakeupSleeper();
		}
	}

	private function queueShieldMitigation(array &$shieldCounts, string $vector, string $ip, bool $strike) : void{
		$key = $vector . "|" . $ip . "|" . ($strike ? "1" : "0");
		$shieldCounts[$key] = ($shieldCounts[$key] ?? 0) + 1;
	}

	private static function isLocalIp(string $ip) : bool{
		return $ip === "127.0.0.1" || $ip === "::1" || str_starts_with($ip, "127.");
	}

	private function notifyOpen(int $id, string $ip, int $port) : void{
		$this->toMainQueue[] = chr(self::IPC_TO_MAIN_OPEN) . pack("Nn", $id, $port) . $ip;
		$this->notifier->wakeupSleeper();
	}

	private function notifyPacket(int $id, int $packetId, string $payload) : void{
		$this->toMainQueue[] = chr(self::IPC_TO_MAIN_PACKET) . pack("NN", $id, $packetId) . $payload;
		$this->notifier->wakeupSleeper();
	}

	private function notifyLegacyPing(int $id) : void{
		$this->toMainQueue[] = chr(self::IPC_TO_MAIN_LEGACY_PING) . pack("N", $id);
		$this->notifier->wakeupSleeper();
	}

	private function dropClient(array &$clients, int $id, string $reason) : void{
		if(!isset($clients[$id])){
			return;
		}
		@fclose($clients[$id]["sock"]);
		unset($clients[$id]);
		$this->toMainQueue[] = chr(self::IPC_TO_MAIN_CLOSE) . pack("N", $id) . $reason;
		$this->notifier->wakeupSleeper();
	}
}
