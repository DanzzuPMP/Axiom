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
use RuntimeException;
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
use function strlen;
use function strrpos;
use function substr;
use function unpack;
use function zlib_decode;
use function zlib_encode;
use const STREAM_SERVER_BIND;
use const STREAM_SERVER_LISTEN;
use const ZLIB_ENCODING_DEFLATE;

final class JavaSocketThread extends Thread{

	public const IPC_TO_MAIN_OPEN = 1;
	public const IPC_TO_MAIN_PACKET = 2;
	public const IPC_TO_MAIN_CLOSE = 3;

	public const IPC_TO_THREAD_SEND = 1;
	public const IPC_TO_THREAD_COMPRESS = 2;
	public const IPC_TO_THREAD_ENCRYPT = 3;
	public const IPC_TO_THREAD_CLOSE = 4;

	private const MAX_PACKET_BYTES = 2097152;
	private const MAX_BUFFER_BYTES = 4194304;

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
			$this->logger->critical($this->startupError);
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
				$this->queueOutboundPacket($clients, $id, $packetId, $payload);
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
			}
		}
	}

	private function queueOutboundPacket(array &$clients, int $id, int $packetId, string $payload) : void{
		$inner = JavaBinaryStream::encodeVarInt($packetId) . $payload;
		$threshold = $clients[$id]["compress"];
		if($threshold >= 0){
			$rawLen = strlen($inner);
			if($rawLen >= $threshold){
				$compressed = @zlib_encode($inner, ZLIB_ENCODING_DEFLATE, 6);
				if($compressed === false){
					$this->dropClient($clients, $id, "Compression failed");
					return;
				}
				$body = JavaBinaryStream::encodeVarInt($rawLen) . $compressed;
			}else{
				$body = "\x00" . $inner;
			}
		}else{
			$body = $inner;
		}

		$frame = JavaBinaryStream::encodeVarInt(strlen($body)) . $body;
		if($clients[$id]["cipher"] !== null){
			$frame = $clients[$id]["cipher"]->encrypt($frame);
		}
		$clients[$id]["tx"] .= $frame;
	}

	private function handleIncomingBytes(array &$clients, int $id, string $chunk) : void{
		$client = &$clients[$id];
		if($client["cipher"] !== null){
			$chunk = $client["cipher"]->decrypt($chunk);
		}
		if(!$client["seenBytes"] && $chunk !== ""){
			$client["seenBytes"] = true;
			// Drop legacy pre-Netty 0xFE server list pings cleanly without VarInt parsing errors.
			if($chunk[0] === "\xfe"){
				$this->dropClient($clients, $id, "Legacy ping ignored");
				return;
			}
		}

		$client["rx"] .= $chunk;
		if(strlen($client["rx"]) > self::MAX_BUFFER_BYTES){
			$this->dropClient($clients, $id, "Receive buffer limit exceeded");
			return;
		}

		while($client["rx"] !== ""){
			$lenInfo = $this->tryReadVarInt($client["rx"], 0);
			if($lenInfo === null){
				if(strlen($client["rx"]) >= 5){
					$this->dropClient($clients, $id, "Malformed VarInt frame header");
				}
				return;
			}

			[$packetLen, $hdrBytes] = $lenInfo;
			if($packetLen <= 0 || $packetLen > self::MAX_PACKET_BYTES){
				$this->dropClient($clients, $id, "Invalid packet length: " . $packetLen);
				return;
			}
			if(strlen($client["rx"]) < $hdrBytes + $packetLen){
				return;
			}

			$frame = substr($client["rx"], $hdrBytes, $packetLen);
			$client["rx"] = substr($client["rx"], $hdrBytes + $packetLen);

			try{
				if($client["compress"] >= 0){
					$dataLenInfo = $this->tryReadVarInt($frame, 0);
					if($dataLenInfo === null){
						throw new RuntimeException("Truncated compressed frame");
					}
					[$uncompressedLen, $dlBytes] = $dataLenInfo;
					$body = substr($frame, $dlBytes);
					if($uncompressedLen === 0){
						$inner = $body;
					}else{
						if($uncompressedLen > self::MAX_PACKET_BYTES){
							throw new RuntimeException("Uncompressed packet exceeds limit");
						}
						$inner = @zlib_decode($body, self::MAX_PACKET_BYTES);
						if(!is_string($inner) || strlen($inner) !== $uncompressedLen){
							throw new RuntimeException("Compressed packet length mismatch");
						}
					}
				}else{
					$inner = $frame;
				}

				$pidInfo = $this->tryReadVarInt($inner, 0);
				if($pidInfo === null){
					throw new RuntimeException("Missing packet ID");
				}
				[$packetId, $pidBytes] = $pidInfo;
				$payload = substr($inner, $pidBytes);

				$this->notifyPacket($id, $packetId, $payload);
			}catch(Throwable $e){
				$this->dropClient($clients, $id, "Packet framing error: " . $e->getMessage());
				return;
			}
		}
	}

	/**
	 * @return array{0: int, 1: int}|null
	 */
	private function tryReadVarInt(string $buffer, int $offset) : ?array{
		$len = strlen($buffer);
		$value = 0;
		$pos = 0;
		$consumed = 0;
		while($offset + $consumed < $len){
			$byte = ord($buffer[$offset + $consumed]);
			$consumed++;
			$value |= ($byte & 0x7f) << $pos;
			if(($byte & 0x80) === 0){
				if(($value & 0x80000000) !== 0){
					$value -= 0x100000000;
				}
				return [$value, $consumed];
			}
			$pos += 7;
			if($pos >= 32){
				return null;
			}
		}
		return null;
	}

	private function notifyOpen(int $id, string $ip, int $port) : void{
		$this->toMainQueue[] = chr(self::IPC_TO_MAIN_OPEN) . pack("Nn", $id, $port) . $ip;
		$this->notifier->wakeupSleeper();
	}

	private function notifyPacket(int $id, int $packetId, string $payload) : void{
		$this->toMainQueue[] = chr(self::IPC_TO_MAIN_PACKET) . pack("NN", $id, $packetId) . $payload;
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
