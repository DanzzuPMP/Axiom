<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\event\level;

use pocketmine\level\format\Chunk;
use pocketmine\level\Level;

abstract class ChunkEvent extends LevelEvent{
	private $chunk;

	public function __construct(Level $level, Chunk $chunk){
		parent::__construct($level);
		$this->chunk = $chunk;
	}

	public function getChunk() : Chunk{
		return $this->chunk;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
