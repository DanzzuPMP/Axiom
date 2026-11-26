<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\entity\utils;

use pocketmine\entity\Mob;
use pocketmine\math\Vector3;

class RandomPositionGenerator{

	public static function findRandomTargetBlockAwayFrom(Mob $entity, int $xz, int $y, Vector3 $targetPos) : ?Vector3{
		return self::findRandomTargetBlock($entity, $xz, $y, $entity->subtract($targetPos));
	}

	public static function findRandomTargetBlock(Mob $entity, int $dxz, int $dy, ?Vector3 $targetPos = null) : ?Vector3{
		$currentWeight = PHP_INT_MIN;
		$currentPos = null;
		for($i = 0; $i < 10; $i++){
			$x = $entity->random->nextBoundedInt(2 * $dxz + 1) - $dxz;
			$y = $entity->random->nextBoundedInt(2 * $dy + 1) - $dy;
			$z = $entity->random->nextBoundedInt(2 * $dxz + 1) - $dxz;

			if($targetPos === null or ($x * $targetPos->x + $z * $targetPos->z) > 0){
				$targetVector = $entity->asVector3()->add($x, $y, $z);

				
				if(($maxY = $entity->level->getHeightMap($targetVector->getFloorX(), $targetVector->getFloorZ()) + 1) < $targetVector->y){
					$targetVector->y = $maxY;
				}

				$weight = $entity->getBlockPathWeight($targetVector);
				if($weight > $currentWeight){
					$currentWeight = $weight;
					$currentPos = $targetVector;
				}
			}
		}

		return $currentPos;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
