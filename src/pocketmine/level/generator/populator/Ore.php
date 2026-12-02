<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\level\generator\populator;

use pocketmine\level\ChunkManager;
use pocketmine\level\generator\object\Ore as ObjectOre;
use pocketmine\level\generator\object\OreType;
use pocketmine\utils\Random;

class Ore extends Populator{
	private $oreTypes = [];

	public function populate(ChunkManager $level, int $chunkX, int $chunkZ, Random $random){
		$seed = $level->getSeed();
		$clipped = new ClippedChunkManager($level, $chunkX, $chunkZ);
		$cMinX = $chunkX << 4;
		$cMaxX = $cMinX + 15;
		$cMinZ = $chunkZ << 4;
		$cMaxZ = $cMinZ + 15;

		// Evaluate 2x2 neighbor origins deterministically and clip ore veins to ($chunkX, $chunkZ)
		for($nx = $chunkX - 1; $nx <= $chunkX; ++$nx){
			for($nz = $chunkZ - 1; $nz <= $chunkZ; ++$nz){
				if($level->getChunk($nx, $nz) === null){
					continue;
				}
				$nr = new Random(0x4f5245 ^ ($nx << 8) ^ $nz ^ $seed);
				foreach($this->oreTypes as $typeIdx => $type){
					$margin = (int) ($type->clusterSize / 4) + 3;
					for($i = 0; $i < $type->clusterCount; ++$i){
						$x = $nr->nextRange($nx << 4, ($nx << 4) + 15);
						$y = $nr->nextRange($type->minHeight, $type->maxHeight);
						$z = $nr->nextRange($nz << 4, ($nz << 4) + 15);
						// ObjectOre centers veins at ($x + 8, $z + 8)
						$cx = $x + 8;
						$cz = $z + 8;
						if($cx + $margin < $cMinX or $cx - $margin > $cMaxX or $cz + $margin < $cMinZ or $cz - $margin > $cMaxZ){
							continue;
						}
						$vr = new Random(($x * 73856093) ^ ($y * 19349663) ^ ($z * 83492791) ^ ($typeIdx << 12) ^ $seed);
						$ore = new ObjectOre($vr, $type);
						$ore->placeObject($clipped, $x, $y, $z);
					}
				}
			}
		}
	}

	public function setOreTypes(array $types){
		$this->oreTypes = $types;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
