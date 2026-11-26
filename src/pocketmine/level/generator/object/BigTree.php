<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\level\generator\object;

use pocketmine\level\ChunkManager;
use pocketmine\utils\Random;

class BigTree extends Tree{
	private $trunkHeightMultiplier = 0.618;
	private $trunkHeight;
	private $leafAmount = 1;
	private $leafDistanceLimit = 5;
	private $widthScale = 1;
	private $branchSlope = 0.381;

	private $totalHeight = 6;
	private $leavesHeight = 3;
	protected $radiusIncrease = 0;
	private $addLeavesVines = false;
	private $addLogVines = false;
	private $addCocoaPlants = false;

	public function canPlaceObject(ChunkManager $level, int $x, int $y, int $z, Random $random) : bool{
		return false;
	}

	public function placeObject(ChunkManager $level, int $x, int $y, int $z, Random $random){

		
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
