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
use function chr;
use function fclose;
use function feof;
use function fread;
use function fwrite;
use function ord;
use function pack;
use function stream_select;
use function stream_set_blocking;
use function stream_socket_accept;
use function stream_socket_get_name;
use function stream_socket_server;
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

	public const IPC_TO_THREAD_SEND = 1;
	public const IPC_TO_THREAD_COMPRESS = 2;
	public const IPC_TO_THREAD_ENCRYPT = 3;
	public const IPC_TO_THREAD_CLOSE = 4;
	public const IPC_TO_THREAD_SEND_RAW_CLOSE = 5;

	private string $bindIp;
	private int $port;
	private ThreadSafeLogger $logger;
	private SleeperNotifier $notifier;
	private ThreadSafeArray $toMainQueue;
	private ThreadSafeArray $toThreadQueue;
	private bool $shutdown = false;
	private string $startupError = "";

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
		/** @var array<int, array{sock: resource, ip: string, port: int, rx: string, tx: string, compress: int, cipher: ?JavaCipher, seenBytes: bool, closingAfterFlush: bool, closeReason: string}> */
		$clients = [];

		while(!$this->shutdown){
			$this->drainMainCommands($clients);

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

			$ready = @stream_select($read, $write, $except, 0, 5000);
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
							"closeReason" => ""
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

				$this->handleIncomingBytes($clients, $id, $chunk);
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

	private function drainMainCommands(array &$clients) : void{
		while(($cmd = $this->toThreadQueue->shift()) !== null){
			$op = ord($cmd[0]);
			$id = unpack("N", substr($cmd, 1, 4))[1];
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

	private function handleIncomingBytes(array &$clients, int $id, string $chunk) : void{
		$client = &$clients[$id];
		JavaFrameCodec::consumeIncoming(
			$client,
			$chunk,
			function(int $packetId, string $payload) use ($id) : void{
				$this->notifyPacket($id, $packetId, $payload);
			},
			function() use ($id) : void{
				$this->notifyLegacyPing($id);
			},
			function(string $reason) use (&$clients, $id) : void{
				$this->dropClient($clients, $id, $reason);
			}
		);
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
