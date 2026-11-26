<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\level\biome;

use pocketmine\entity\Entity;
use pocketmine\utils\WeightedRandomItem;

class SpawnListEntry extends WeightedRandomItem{
	public $entityClass;
	public $minGroupCount = 0;
	public $maxGroupCount = 0;

	public function __construct(string $entityClass, int $itemWeight, int $minGroupCount, int $maxGroupCount){
		parent::__construct($itemWeight);

		$this->entityClass = $entityClass;
		$this->minGroupCount = $minGroupCount;
		$this->maxGroupCount = $maxGroupCount;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
