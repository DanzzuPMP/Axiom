<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\nethernet\negotiation;

use function count;
use function explode;
use function filter_var;
use function implode;
use function preg_match;
use function rtrim;
use function str_contains;
use function str_starts_with;
use function strlen;
use function strtolower;
use function substr;
use const FILTER_VALIDATE_IP;

final class IceCandidate{

	private const TYPE_HOST = "host";
	private const TYPE_SERVER_REFLEXIVE = "srflx";
	private const TYPE_RELAY = "relay";

	private const COMPONENT = "1";

	public const SERVER_REFLEXIVE_PRIORITY = (100 << 24) + (65535 << 8) + 255;

	public function __construct(
		public readonly string $foundation,
		public readonly string $protocol,
		public readonly string $priority,
		public readonly string $address,
		public readonly string $port,
		public readonly string $type,
		public readonly ?string $relatedAddress = null,
		public readonly ?string $relatedPort = null
	){}

	public static function parse(string $value) : ?self{
		$parts = explode(" ", $value);
		if(count($parts) < 8 || $parts[6] !== "typ"){
			return null;
		}

		$related = [];
		for($i = 8; $i + 1 < count($parts); $i += 2){
			$related[$parts[$i]] = $parts[$i + 1];
		}

		return new self($parts[0], $parts[2], $parts[3], $parts[4], $parts[5], $parts[7], $related["raddr"] ?? null, $related["rport"] ?? null);
	}

	public static function isAcceptableFromPeer(string $value) : bool{
		foreach(["a=", "candidate:"] as $prefix){
			if(str_starts_with($value, $prefix)){
				$value = substr($value, strlen($prefix));
			}
		}

		
		if(preg_match('/^\S+ \d+ \S+ \d+ (\S+) \d{1,5} typ \S+(?: \S+)*$/D', rtrim($value), $matches) !== 1){
			return false;
		}

		return filter_var($matches[1], FILTER_VALIDATE_IP) !== false;
	}

	public static function serverReflexive(string $foundation, string $address, string $port, int $priority = self::SERVER_REFLEXIVE_PRIORITY) : self{
		return new self($foundation, "UDP", (string) $priority, $address, (string) $port, self::TYPE_SERVER_REFLEXIVE);
	}

	public function withoutRelatedAddress() : self{
		return new self($this->foundation, $this->protocol, $this->priority, $this->address, $this->port, $this->type);
	}

	public function isHost() : bool{
		return $this->type === self::TYPE_HOST;
	}

	public function isUdpHost() : bool{
		return $this->isHost() && strtolower($this->protocol) === "udp";
	}

	public function isIpv6() : bool{
		return str_contains($this->address, ":");
	}

	public function toString() : string{
		$parts = [$this->foundation, self::COMPONENT, strtoupper($this->protocol), $this->priority, $this->address, $this->port, "typ", $this->type];
		if($this->type === self::TYPE_SERVER_REFLEXIVE || $this->type === self::TYPE_RELAY){
			$parts[] = "raddr";
			$parts[] = $this->relatedAddress ?? ($this->isIpv6() ? "::" : "0.0.0.0");
			$parts[] = "rport";
			$parts[] = $this->relatedPort ?? "0";
		}

		return implode(" ", $parts);
	}
}
