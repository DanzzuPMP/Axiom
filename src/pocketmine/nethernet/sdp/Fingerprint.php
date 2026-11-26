<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\nethernet\sdp;

use function count;
use function explode;
use function preg_match;
use function strcasecmp;

final class Fingerprint{

	private const ALGORITHM = "sha-256";
	private const DIGEST_PATTERN = '/^[0-9A-Fa-f]{2}(?::[0-9A-Fa-f]{2})*$/';

	public function __construct(
		private readonly string $algorithm,
		private readonly string $digest
	){
		if(strcasecmp($algorithm, self::ALGORITHM) !== 0){
			throw new SdpException("Fingerprint algorithm must be " . self::ALGORITHM . ", got: $algorithm");
		}
		if(preg_match(self::DIGEST_PATTERN, $digest) !== 1){
			throw new SdpException("Fingerprint digest is not colon-separated hex: $digest");
		}
	}

	public static function parse(string $value) : self{
		$parts = explode(" ", $value, limit: 3);
		if(count($parts) !== 2){
			throw new SdpException("Expected an algorithm and a digest separated by one space, got: $value");
		}

		return new self($parts[0], $parts[1]);
	}

	public function getAlgorithm() : string{ return $this->algorithm; }

	public function getDigest() : string{ return $this->digest; }

	public function equals(self $other) : bool{
		return strcasecmp($this->algorithm, $other->algorithm) === 0 && strcasecmp($this->digest, $other->digest) === 0;
	}

	public function toAttributeValue() : string{
		return $this->algorithm . " " . $this->digest;
	}

	public function toCanonicalPayload() : string{
		return '{"fingerprint":[{"algorithm":"' . $this->algorithm . '","digest":"' . $this->digest . '"}]}';
	}
}
