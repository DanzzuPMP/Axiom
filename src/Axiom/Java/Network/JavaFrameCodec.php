<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace Axiom\Java\Network;

use RuntimeException;
use Throwable;
use function chr;
use function function_exists;
use function is_string;
use function libdeflate_zlib_compress;
use function mb_convert_encoding;
use function ord;
use function pack;
use function strlen;
use function substr;
use function zlib_decode;
use function zlib_encode;
use const ZLIB_ENCODING_DEFLATE;

final class JavaFrameCodec{

	public const MAX_PACKET_BYTES = 2097152;
	public const MAX_BUFFER_BYTES = 4194304;

	/**
	 * Detects whether an incoming TCP stream starts with a Java Edition handshake or legacy ping.
	 */
	public static function isJavaHandshakePrefix(string $data) : bool{
		$len = strlen($data);
		if($len === 0){
			return false;
		}
		if($data[0] === "\xfe"){
			return true;
		}
		$first = ord($data[0]);
		if(($first & 0x80) === 0){
			return $len >= 2 && $first >= 5 && $data[1] === "\x00";
		}
		if($len >= 3){
			$second = ord($data[1]);
			if(($second & 0x80) === 0){
				return $data[2] === "\x00";
			}
		}
		return false;
	}

	public static function encodeFrame(int $packetId, string $payload, int $compressThreshold, ?JavaCipher $cipher) : string{
		$inner = JavaBinaryStream::encodeVarInt($packetId) . $payload;
		if($compressThreshold >= 0){
			$rawLen = strlen($inner);
			if($rawLen >= $compressThreshold){
				$compressed = function_exists("libdeflate_zlib_compress")
					? libdeflate_zlib_compress($inner, 6)
					: @zlib_encode($inner, ZLIB_ENCODING_DEFLATE, 6);
				if($compressed === false){
					throw new RuntimeException("Compression failed");
				}
				$body = JavaBinaryStream::encodeVarInt($rawLen) . $compressed;
			}else{
				$body = "\x00" . $inner;
			}
		}else{
			$body = $inner;
		}

		$frame = JavaBinaryStream::encodeVarInt(strlen($body)) . $body;
		if($cipher !== null){
			$frame = $cipher->encrypt($frame);
		}
		return $frame;
	}

	public static function encodeLegacyPingKick(string $motd, int $onlinePlayers, int $maxPlayers, int $protocol, string $versionName) : string{
		$payloadStr = "\xc2\xa71\x00" . $protocol . "\x00" . $versionName . "\x00" . $motd . "\x00" . $onlinePlayers . "\x00" . $maxPlayers;
		$utf16 = mb_convert_encoding($payloadStr, "UTF-16BE", "UTF-8");
		$charCount = (int) (strlen($utf16) / 2);
		return "\xff" . pack("n", $charCount) . $utf16;
	}

	/**
	 * @param array{rx: string, compress: int, cipher: ?JavaCipher, seenBytes: bool} $client
	 * @param callable(int, string): void $onPacket
	 * @param callable(): void $onLegacyPing
	 * @param callable(string): void $onDrop
	 */
	public static function consumeIncoming(array &$client, string $chunk, callable $onPacket, callable $onLegacyPing, callable $onDrop) : void{
		if($client["cipher"] !== null){
			$chunk = $client["cipher"]->decrypt($chunk);
		}
		if(!$client["seenBytes"] && $chunk !== ""){
			$client["seenBytes"] = true;
			if($chunk[0] === "\xfe"){
				$onLegacyPing();
				return;
			}
		}

		$client["rx"] .= $chunk;
		if(strlen($client["rx"]) > self::MAX_BUFFER_BYTES){
			$onDrop("Receive buffer limit exceeded");
			return;
		}

		while($client["rx"] !== ""){
			$lenInfo = self::tryReadVarInt($client["rx"], 0);
			if($lenInfo === null){
				if(strlen($client["rx"]) >= 5){
					$onDrop("Malformed VarInt frame header");
				}
				return;
			}

			[$packetLen, $hdrBytes] = $lenInfo;
			if($packetLen <= 0 || $packetLen > self::MAX_PACKET_BYTES){
				$onDrop("Invalid packet length: " . $packetLen);
				return;
			}
			if(strlen($client["rx"]) < $hdrBytes + $packetLen){
				return;
			}

			$frame = substr($client["rx"], $hdrBytes, $packetLen);
			$client["rx"] = substr($client["rx"], $hdrBytes + $packetLen);

			try{
				if($client["compress"] >= 0){
					$dataLenInfo = self::tryReadVarInt($frame, 0);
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

				$pidInfo = self::tryReadVarInt($inner, 0);
				if($pidInfo === null){
					throw new RuntimeException("Missing packet ID");
				}
				[$packetId, $pidBytes] = $pidInfo;
				$payload = substr($inner, $pidBytes);

				$onPacket($packetId, $payload);
			}catch(Throwable $e){
				$onDrop("Packet framing error: " . $e->getMessage());
				return;
			}
		}
	}

	/**
	 * @return array{0: int, 1: int}|null
	 */
	public static function tryReadVarInt(string $buffer, int $offset) : ?array{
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
}
