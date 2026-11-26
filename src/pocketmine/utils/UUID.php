<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\utils;

use InvalidArgumentException;
use function bin2hex;
use function getmypid;
use function getmyuid;
use function hash;
use function hex2bin;
use function implode;
use function mt_rand;
use function pack;
use function str_replace;
use function strlen;
use function substr;
use function time;
use function trim;
use function unpack;

class UUID{

	private $parts;
	private $version;

	public function __construct(int $part1 = 0, int $part2 = 0, int $part3 = 0, int $part4 = 0, int $version = null){
		$this->parts = [$part1, $part2, $part3, $part4];

		$this->version = $version ?? ($this->parts[1] & 0xf000) >> 12;
	}

	public function getVersion() : int{
		return $this->version;
	}

	public function equals(UUID $uuid) : bool{
		return $uuid->parts === $this->parts;
	}

	public static function fromString(string $uuid, int $version = null) : UUID{
		return self::fromBinary(hex2bin(str_replace("-", "", trim($uuid))), $version);
	}

	public static function fromBinary(string $uuid, int $version = null) : UUID{
		if(strlen($uuid) !== 16){
			throw new InvalidArgumentException("Must have exactly 16 bytes");
		}

		return new UUID((unpack("N", substr($uuid, 0, 4))[1] << 32 >> 32), (unpack("N", substr($uuid, 4, 4))[1] << 32 >> 32), (unpack("N", substr($uuid, 8, 4))[1] << 32 >> 32), (unpack("N", substr($uuid, 12, 4))[1] << 32 >> 32), $version);
	}

	public static function fromData(string ...$data) : UUID{
		$hash = hash("md5", implode($data), true);

		return self::fromBinary($hash, 3);
	}

	public static function fromRandom() : UUID{
		return self::fromData((pack("N", time())), (pack("n", getmypid())), (pack("n", getmyuid())), (pack("N", mt_rand(-0x7fffffff, 0x7fffffff))), (pack("N", mt_rand(-0x7fffffff, 0x7fffffff))));
	}

	public function toBinary() : string{
		return (pack("N", $this->parts[0])) . (pack("N", $this->parts[1])) . (pack("N", $this->parts[2])) . (pack("N", $this->parts[3]));
	}

	public function toString() : string{
		$hex = bin2hex($this->toBinary());

		
		return substr($hex, 0, 8) . "-" . substr($hex, 8, 4) . "-" . substr($hex, 12, 4) . "-" . substr($hex, 16, 4) . "-" . substr($hex, 20, 12);
	}

	public function __toString() : string{
		return $this->toString();
	}

	public function getPart(int $partNumber){
		if($partNumber < 0 or $partNumber > 3){
			throw new InvalidArgumentException("Invalid UUID part index $partNumber");
		}
		return $this->parts[$partNumber];
	}

	public function getParts() : array{
		return $this->parts;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
