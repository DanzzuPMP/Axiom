<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\event\level;

use pocketmine\level\Level;
use pocketmine\level\Position;

class SpawnChangeEvent extends LevelEvent{
	private $previousSpawn;

	public function __construct(Level $level, Position $previousSpawn){
		parent::__construct($level);
		$this->previousSpawn = $previousSpawn;
	}

	public function getPreviousSpawn() : Position{
		return $this->previousSpawn;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
