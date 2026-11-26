<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol\types;

class ChunkCacheBlob{
	private $hash;
	private $payload;

	public function __construct(int $hash, string $payload){
		$this->hash = $hash;
		$this->payload = $payload;
	}

	public function getHash() : int{
		return $this->hash;
	}

	public function getPayload() : string{
		return $this->payload;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
