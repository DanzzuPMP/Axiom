<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\level\biome;

class DesertBiome extends SandyBiome{

	public function __construct(){
		parent::__construct();
		$this->setElevation(63, 74);

		$this->temperature = 2;
		$this->rainfall = 0;

		$this->spawnableCreatureList = [];
	}

	public function getName() : string{
		return "Desert";
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
