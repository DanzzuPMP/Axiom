<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\level\generator\object;

use pocketmine\block\Block;
use pocketmine\block\BlockIds;
use pocketmine\level\ChunkManager;
use pocketmine\math\VectorMath;
use pocketmine\utils\Random;
use function sin;
use const M_PI;

class Ore{
	private $random;
	public $type;

	public function __construct(Random $random, OreType $type){
		$this->type = $type;
		$this->random = $random;
	}

	public function getType() : OreType{
		return $this->type;
	}

	public function canPlaceObject(ChunkManager $level, int $x, int $y, int $z) : bool{
		return $level->getBlockIdAt($x, $y, $z) === Block::STONE;
	}

	public function placeObject(ChunkManager $level, int $x, int $y, int $z){
		$clusterSize = $this->type->clusterSize;
		$angle = $this->random->nextFloat() * M_PI;
		$offset = VectorMath::getDirection2D($angle)->multiply($clusterSize / 8);
		$x1 = $x + 8 + $offset->x;
		$x2 = $x + 8 - $offset->x;
		$z1 = $z + 8 + $offset->y;
		$z2 = $z + 8 - $offset->y;
		$y1 = $y + $this->random->nextBoundedInt(3) + 2;
		$y2 = $y + $this->random->nextBoundedInt(3) + 2;
		for($count = 0; $count <= $clusterSize; ++$count){
			$seedX = $x1 + ($x2 - $x1) * $count / $clusterSize;
			$seedY = $y1 + ($y2 - $y1) * $count / $clusterSize;
			$seedZ = $z1 + ($z2 - $z1) * $count / $clusterSize;
			$size = ((sin($count * (M_PI / $clusterSize)) + 1) * $this->random->nextFloat() * $clusterSize / 16 + 1) / 2;

			$startX = (int) ($seedX - $size);
			$startY = (int) ($seedY - $size);
			$startZ = (int) ($seedZ - $size);
			$endX = (int) ($seedX + $size);
			$endY = (int) ($seedY + $size);
			$endZ = (int) ($seedZ + $size);

			for($x = $startX; $x <= $endX; ++$x){
				$sizeX = ($x + 0.5 - $seedX) / $size;
				$sizeX *= $sizeX;

				if($sizeX < 1){
					for($y = $startY; $y <= $endY; ++$y){
						$sizeY = ($y + 0.5 - $seedY) / $size;
						$sizeY *= $sizeY;

						if($y > 0 and ($sizeX + $sizeY) < 1){
							for($z = $startZ; $z <= $endZ; ++$z){
								$sizeZ = ($z + 0.5 - $seedZ) / $size;
								$sizeZ *= $sizeZ;

								if(($sizeX + $sizeY + $sizeZ) < 1 and $level->getBlockIdAt($x, $y, $z) === Block::STONE){
									$matId = $this->type->material->getId();
									$isMetalOrGemOre = (
										$matId === BlockIds::COAL_ORE ||
										$matId === BlockIds::IRON_ORE ||
										$matId === BlockIds::GOLD_ORE ||
										$matId === BlockIds::LAPIS_ORE ||
										$matId === BlockIds::DIAMOND_ORE ||
										$matId === BlockIds::REDSTONE_ORE ||
										$matId === BlockIds::EMERALD_ORE
									);
									if($isMetalOrGemOre && $this->isSurfaceOrWaterExposed($level, $x, $y, $z)){
										continue;
									}
									$level->setBlockIdAt($x, $y, $z, $matId);
									if($this->type->material->getDamage() !== 0){
										$level->setBlockDataAt($x, $y, $z, $this->type->material->getDamage());
									}
								}
							}
						}
					}
				}
			}
		}
	}

	private function isSurfaceOrWaterExposed(ChunkManager $level, int $x, int $y, int $z) : bool{
		foreach([
			[$x, $y + 1, $z],
			[$x, $y - 1, $z],
			[$x - 1, $y, $z],
			[$x + 1, $y, $z],
			[$x, $y, $z - 1],
			[$x, $y, $z + 1],
		] as [$nx, $ny, $nz]){
			if($ny < 0 || $ny >= 256){
				continue;
			}
			$nid = $level->getBlockIdAt($nx, $ny, $nz);
			if(
				$nid === BlockIds::AIR ||
				$nid === BlockIds::WATER ||
				$nid === BlockIds::STILL_WATER ||
				$nid === BlockIds::FLOWING_LAVA ||
				$nid === BlockIds::STILL_LAVA ||
				$nid === BlockIds::GRASS ||
				$nid === BlockIds::ICE
			){
				return true;
			}
		}
		return false;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
