<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace Axiom\World;

use pocketmine\block\Block;
use pocketmine\level\Level;
use pocketmine\level\Position;
use function abs;
use function floor;
use function max;
use function min;

/**
 * Resolves 8:1 Overworld <-> Nether portal coordinates and safe End arrival positions
 * across classic Bedrock (0.14 - 0.15.10), modern Bedrock (1.26+), and Java Edition.
 */
final class PortalLinker{

	public static function resolveNetherPortalDestination(Position $from, Level $targetLevel, bool $toNether) : Position{
		$targetX = $toNether ? (int) floor($from->x / 8.0) : (int) floor($from->x * 8.0);
		$targetZ = $toNether ? (int) floor($from->z / 8.0) : (int) floor($from->z * 8.0);

		$cx = $targetX >> 4;
		$cz = $targetZ >> 4;
		for($dx = -1; $dx <= 1; ++$dx){
			for($dz = -1; $dz <= 1; ++$dz){
				$targetLevel->loadChunk($cx + $dx, $cz + $dz, true);
				$targetLevel->populateChunk($cx + $dx, $cz + $dz);
			}
		}

		$searchRadius = $toNether ? 16 : 24;
		$minY = $toNether ? 32 : 48;
		$maxY = $toNether ? 114 : 118;

		// 1. Reuse an existing portal nearby if present
		for($r = 0; $r <= $searchRadius; $r += 2){
			for($dx = -$r; $dx <= $r; $dx += 2){
				for($dz = -$r; $dz <= $r; $dz += 2){
					$wx = $targetX + $dx;
					$wz = $targetZ + $dz;
					for($y = $minY; $y <= $maxY; ++$y){
						if($targetLevel->getBlockIdAt($wx, $y, $wz) === Block::PORTAL){
							// Walk down to lowest portal tile in column
							$py = $y;
							while($py > 4 && $targetLevel->getBlockIdAt($wx, $py - 1, $wz) === Block::PORTAL){
								--$py;
							}
							return new Position($wx + 0.5, (float) $py, $wz + 0.5, $targetLevel);
						}
					}
				}
			}
		}

		// 2. Find safe terrain for constructing a new 4x5 portal gate
		$basePos = self::findSafePortalFloor($targetLevel, $targetX, $targetZ, $toNether);
		$px = (int) $basePos->x;
		$py = (int) $basePos->y;
		$pz = (int) $basePos->z;

		self::buildObsidianPortalFrame($targetLevel, $px, $py, $pz);
		return new Position($px + 1.5, (float) ($py + 1), $pz + 0.5, $targetLevel);
	}

	public static function resolveEndDestination(Level $targetLevel, bool $toEnd) : Position{
		if(!$toEnd){
			return $targetLevel->getSafeSpawn();
		}

		$tx = 18;
		$tz = 18;
		$cx = $tx >> 4;
		$cz = $tz >> 4;
		for($dx = -2; $dx <= 2; ++$dx){
			for($dz = -2; $dz <= 2; ++$dz){
				$targetLevel->loadChunk($cx + $dx, $cz + $dz, true);
				$targetLevel->populateChunk($cx + $dx, $cz + $dz);
			}
		}

		$sx = $tx;
		$sz = $tz;
		$sy = -1;
		foreach([[18, 18], [24, 0], [0, 24], [-18, -18], [10, 10]] as [$candX, $candZ]){
			for($y = 92; $y >= 44; --$y){
				$id = $targetLevel->getBlockIdAt($candX, $y, $candZ);
				if(
					($id === Block::END_STONE || $id === Block::OBSIDIAN || $id === Block::END_BRICKS) &&
					$targetLevel->getBlockIdAt($candX, $y + 1, $candZ) === Block::AIR &&
					$targetLevel->getBlockIdAt($candX, $y + 2, $candZ) === Block::AIR
				){
					$sx = $candX;
					$sz = $candZ;
					$sy = $y;
					break 2;
				}
			}
		}
		if($sy < 0){
			$sy = 64;
		}

		// Ensure a 3x3 obsidian platform & 3-block headroom so player never spawns in void/block
		for($dx = -1; $dx <= 1; ++$dx){
			for($dz = -1; $dz <= 1; ++$dz){
				$id = $targetLevel->getBlockIdAt($sx + $dx, $sy, $sz + $dz);
				if($id === Block::AIR){
					$targetLevel->setBlockIdAt($sx + $dx, $sy, $sz + $dz, Block::OBSIDIAN);
					$targetLevel->setBlockDataAt($sx + $dx, $sy, $sz + $dz, 0);
				}
				for($h = 1; $h <= 3; ++$h){
					$targetLevel->setBlockIdAt($sx + $dx, $sy + $h, $sz + $dz, Block::AIR);
					$targetLevel->setBlockDataAt($sx + $dx, $sy + $h, $sz + $dz, 0);
				}
			}
		}
		return new Position($sx + 0.5, (float) ($sy + 1), $sz + 0.5, $targetLevel);
	}

	public static function resolveEndGatewayDestination(Position $from, Level $enderLevel) : Position{
		$distSq = ($from->x * $from->x) + ($from->z * $from->z);
		$toOuter = $distSq < (256.0 * 256.0);

		// Main Island gateway <-> Outer End showcase gateway
		$targetX = $toOuter ? 1024 : 18;
		$targetZ = $toOuter ? 0 : 18;

		$cx = $targetX >> 4;
		$cz = $targetZ >> 4;
		for($dx = -2; $dx <= 2; ++$dx){
			for($dz = -2; $dz <= 2; ++$dz){
				$enderLevel->loadChunk($cx + $dx, $cz + $dz, true);
				$enderLevel->populateChunk($cx + $dx, $cz + $dz);
			}
		}

		// Land safely beside the gateway pedestal (avoid stepping immediately back into gateway center)
		$landX = $toOuter ? $targetX + 4 : $targetX;
		$landZ = $toOuter ? $targetZ + 4 : $targetZ;
		$landY = -1;
		for($y = 98; $y >= 46; --$y){
			$id = $enderLevel->getBlockIdAt($landX, $y, $landZ);
			if(
				($id === Block::END_STONE || $id === Block::OBSIDIAN || $id === Block::END_BRICKS) &&
				$enderLevel->getBlockIdAt($landX, $y + 1, $landZ) === Block::AIR &&
				$enderLevel->getBlockIdAt($landX, $y + 2, $landZ) === Block::AIR
			){
				$landY = $y;
				break;
			}
		}
		if($landY < 0){
			$landY = 64;
			for($dx = -1; $dx <= 1; ++$dx){
				for($dz = -1; $dz <= 1; ++$dz){
					$enderLevel->setBlockIdAt($landX + $dx, $landY, $landZ + $dz, Block::OBSIDIAN);
					$enderLevel->setBlockDataAt($landX + $dx, $landY, $landZ + $dz, 0);
					for($h = 1; $h <= 3; ++$h){
						$enderLevel->setBlockIdAt($landX + $dx, $landY + $h, $landZ + $dz, Block::AIR);
						$enderLevel->setBlockDataAt($landX + $dx, $landY + $h, $landZ + $dz, 0);
					}
				}
			}
		}

		return new Position($landX + 0.5, (float) ($landY + 1), $landZ + 0.5, $enderLevel);
	}

	private static function findSafePortalFloor(Level $level, int $tx, int $tz, bool $inNether) : Position{
		if(!$inNether){
			// Overworld return portal: always prefer sky-exposed surface ground (never underground caves)
			$skipTop = [
				Block::AIR => true,
				Block::STILL_WATER => true,
				Block::FLOWING_WATER => true,
				Block::STILL_LAVA => true,
				Block::FLOWING_LAVA => true,
				Block::LEAVES => true,
				Block::LEAVES2 => true,
				Block::LOG => true,
				Block::LOG2 => true,
				Block::TALL_GRASS => true,
				Block::DOUBLE_PLANT => true,
				Block::DANDELION => true,
				Block::POPPY => true,
				Block::BROWN_MUSHROOM => true,
				Block::RED_MUSHROOM => true,
				Block::SNOW_LAYER => true,
				Block::SUGARCANE_BLOCK => true,
				Block::VINE => true,
				Block::LILY_PAD => true,
				Block::CACTUS => true,
				Block::FIRE => true,
			];
			for($r = 0; $r <= 18; $r += 2){
				for($dx = -$r; $dx <= $r; $dx += 2){
					for($dz = -$r; $dz <= $r; $dz += 2){
						if($r > 0 && abs($dx) < $r && abs($dz) < $r){
							continue;
						}
						$wx = $tx + $dx;
						$wz = $tz + $dz;
						for($y = 192; $y >= 62; --$y){
							$id = $level->getBlockIdAt($wx, $y, $wz);
							if($id === Block::AIR || $id === Block::SNOW_LAYER || $id === Block::TALL_GRASS || $id === Block::DOUBLE_PLANT){
								continue;
							}
							if(!isset($skipTop[$id])){
								return new Position($wx, $y, $wz, $level);
							}
							break;
						}
					}
				}
			}
			// Fallback over water/forest: stay at highest surface block above sea level
			$topY = max(64, $level->getHighestBlockAt($tx, $tz));
			return new Position($tx, $topY, $tz, $level);
		}

		// Nether portal placement inside safe cavern range
		$yMin = 35;
		$yMax = 92;

		for($r = 0; $r <= 14; $r += 2){
			for($dx = -$r; $dx <= $r; $dx += 2){
				for($dz = -$r; $dz <= $r; $dz += 2){
					$wx = $tx + $dx;
					$wz = $tz + $dz;
					for($y = $yMax; $y >= $yMin; --$y){
						$ground = $level->getBlockIdAt($wx, $y, $wz);
						if(
							$ground !== Block::AIR &&
							$ground !== Block::STILL_LAVA &&
							$ground !== Block::FLOWING_LAVA &&
							$ground !== Block::STILL_WATER &&
							$ground !== Block::FLOWING_WATER &&
							$ground !== Block::BEDROCK &&
							$ground !== Block::FIRE &&
							$level->getBlockIdAt($wx, $y + 1, $wz) === Block::AIR &&
							$level->getBlockIdAt($wx, $y + 2, $wz) === Block::AIR &&
							$level->getBlockIdAt($wx, $y + 3, $wz) === Block::AIR
						){
							return new Position($wx, $y, $wz, $level);
						}
					}
				}
			}
		}

		return new Position($tx, 50, $tz, $level);
	}

	private static function buildObsidianPortalFrame(Level $level, int $ox, int $oy, int $oz) : void{
		// Solid 4x3 obsidian landing pad beneath and around portal
		for($dx = 0; $dx <= 3; ++$dx){
			for($dz = -1; $dz <= 1; ++$dz){
				$level->setBlockIdAt($ox + $dx, $oy, $oz + $dz, Block::OBSIDIAN);
				$level->setBlockDataAt($ox + $dx, $oy, $oz + $dz, 0);
				// Clear standing headroom on both front/back sides of portal
				for($dy = 1; $dy <= 4; ++$dy){
					$level->setBlockIdAt($ox + $dx, $oy + $dy, $oz + $dz, Block::AIR);
					$level->setBlockDataAt($ox + $dx, $oy + $dy, $oz + $dz, 0);
				}
			}
		}
		// 4x5 Obsidian Frame on oz (meta 0 = X-aligned portal)
		for($dx = 0; $dx <= 3; ++$dx){
			$level->setBlockIdAt($ox + $dx, $oy + 4, $oz, Block::OBSIDIAN);
		}
		for($dy = 1; $dy <= 3; ++$dy){
			$level->setBlockIdAt($ox, $oy + $dy, $oz, Block::OBSIDIAN);
			$level->setBlockIdAt($ox + 3, $oy + $dy, $oz, Block::OBSIDIAN);
			$level->setBlockIdAt($ox + 1, $oy + $dy, $oz, Block::PORTAL);
			$level->setBlockDataAt($ox + 1, $oy + $dy, $oz, 1);
			$level->setBlockIdAt($ox + 2, $oy + $dy, $oz, Block::PORTAL);
			$level->setBlockDataAt($ox + 2, $oy + $dy, $oz, 1);
		}
	}
}
