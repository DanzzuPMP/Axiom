<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\event\level;

use pocketmine\level\format\Chunk;
use pocketmine\level\Level;

class ChunkLoadEvent extends ChunkEvent{
	private $newChunk;

	public function __construct(Level $level, Chunk $chunk, bool $newChunk){
		parent::__construct($level, $chunk);
		$this->newChunk = $newChunk;
	}

	public function isNewChunk() : bool{
		return $this->newChunk;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
