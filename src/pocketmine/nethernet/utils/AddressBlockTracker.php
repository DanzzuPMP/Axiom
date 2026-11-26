<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\nethernet\utils;

use const INF;

final class AddressBlockTracker implements AddressBlockList{

	private array $blocked = [];

	private float $now = 0.0;
	private float $nextExpiry = INF;

	public function block(string $address, float $until = INF) : void{
		$address = self::key($address);
		if(($this->blocked[$address] ?? 0.0) >= $until){
			return;
		}

		$this->blocked[$address] = $until;
		if($until < $this->nextExpiry){
			$this->nextExpiry = $until;
		}
	}

	public function unblock(string $address) : void{
		unset($this->blocked[self::key($address)]);
	}

	public function isBlocked(string $address) : bool{
		$until = $this->blocked[self::key($address)] ?? null;

		return $until !== null && $until > $this->now;
	}

	public function update(float $now) : void{
		$this->now = $now;
		if($now < $this->nextExpiry){
			return;
		}

		$this->nextExpiry = INF;
		foreach($this->blocked as $address => $until){
			if($until <= $now){
				unset($this->blocked[$address]);
			}elseif($until < $this->nextExpiry){
				$this->nextExpiry = $until;
			}
		}
	}

	private static function key(string $address) : string{
		return InternetAddress::normalizeIp($address) ?? $address;
	}
}
