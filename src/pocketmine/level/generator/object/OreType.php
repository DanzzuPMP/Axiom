<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\level\generator\object;

use pocketmine\block\Block;

class OreType{
	public $material;
	public $clusterCount;
	public $clusterSize;
	public $maxHeight;
	public $minHeight;

	public function __construct(Block $material, int $clusterCount, int $clusterSize, int $minHeight, int $maxHeight){
		$this->material = $material;
		$this->clusterCount = $clusterCount;
		$this->clusterSize = $clusterSize;
		$this->maxHeight = $maxHeight;
		$this->minHeight = $minHeight;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
