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

	public static function resolveNetherPortalDestination(Position $from, Level $targetLevel, bool $toNether, ?Position $returnHint = null) : Position{
		$targetX = $toNether ? (int) floor($from->x / 8.0) : (int) floor($from->x * 8.0);
		$targetZ = $toNether ? (int) floor($from->z / 8.0) : (int) floor($from->z * 8.0);

		// 1a. Fast exact check around the portal the player originally stepped through (if nearby in scaled space)
		if($returnHint instanceof Position && $returnHint->isValid() && $returnHint->getLevel() === $targetLevel){
			$hintDx = $returnHint->x - $targetX;
			$hintDz = $returnHint->z - $targetZ;
			if(($hintDx * $hintDx + $hintDz * $hintDz) <= (160 * 160)){
				$hx = (int) floor($returnHint->x);
				$hz = (int) floor($returnHint->z);
				$bestPos = self::findNearestPortalInRange($targetLevel, $hx, $hz, 6, 2, 125, (int) round($returnHint->y));
				if($bestPos !== null){
					return $bestPos;
				}
			}
		}

		// 1b. Palette-accelerated vanilla-style scan across existing generated chunks (never skips odd coords)
		$searchRadius = $toNether ? 32 : 128;
		$bestPortal = self::findNearestPortalAcrossChunks($targetLevel, $targetX, $targetZ, $searchRadius, (int) round($from->y));
		if($bestPortal !== null){
			return $bestPortal;
		}

		$cx = $targetX >> 4;
		$cz = $targetZ >> 4;
		for($dx = -1; $dx <= 1; ++$dx){
			for($dz = -1; $dz <= 1; ++$dz){
				$targetLevel->loadChunk($cx + $dx, $cz + $dz, true);
				$targetLevel->populateChunk($cx + $dx, $cz + $dz);
			}
		}

		// Re-check newly loaded 3x3 chunk area once before constructing a brand new gate
		$bestPortal = self::findNearestPortalAcrossChunks($targetLevel, $targetX, $targetZ, 24, (int) round($from->y));
		if($bestPortal !== null){
			return $bestPortal;
		}

		// 2. Find safe terrain for constructing a new 4x5 portal gate
		$basePos = self::findSafePortalFloor($targetLevel, $targetX, $targetZ, $toNether);
		$px = (int) $basePos->x;
		$py = (int) $basePos->y;
		$pz = (int) $basePos->z;

		self::buildObsidianPortalFrame($targetLevel, $px, $py, $pz);
		return new Position($px + 1.5, (float) ($py + 1), $pz + 0.5, $targetLevel);
	}

	private static function findNearestPortalInRange(Level $level, int $centerX, int $centerZ, int $radius, int $minY, int $maxY, int $refY) : ?Position{
		$bestPos = null;
		$bestDist = PHP_INT_MAX;
		for($dx = -$radius; $dx <= $radius; ++$dx){
			for($dz = -$radius; $dz <= $radius; ++$dz){
				$wx = $centerX + $dx;
				$wz = $centerZ + $dz;
				for($y = $minY; $y <= $maxY; ++$y){
					if($level->getBlockIdAt($wx, $y, $wz) === Block::PORTAL){
						$py = $y;
						while($py > 2 && $level->getBlockIdAt($wx, $py - 1, $wz) === Block::PORTAL){
							--$py;
						}
						$dist = ($dx * $dx) + ($dz * $dz) + (($py - $refY) * ($py - $refY));
						if($dist < $bestDist){
							$bestDist = $dist;
							$bestPos = new Position($wx + 0.5, (float) $py, $wz + 0.5, $level);
						}
						break;
					}
				}
			}
		}
		return $bestPos;
	}

	private static function findNearestPortalAcrossChunks(Level $level, int $targetX, int $targetZ, int $searchRadius, int $refY) : ?Position{
		$minCx = ($targetX - $searchRadius) >> 4;
		$maxCx = ($targetX + $searchRadius) >> 4;
		$minCz = ($targetZ - $searchRadius) >> 4;
		$maxCz = ($targetZ + $searchRadius) >> 4;
		$rSqLimit = $searchRadius * $searchRadius;
		$bestPos = null;
		$bestDist = PHP_INT_MAX;

		for($cx = $minCx; $cx <= $maxCx; ++$cx){
			for($cz = $minCz; $cz <= $maxCz; ++$cz){
				$chunk = $level->getChunk($cx, $cz, false);
				if($chunk === null){
					if(!$level->isChunkGenerated($cx, $cz)){
						continue;
					}
					$level->loadChunk($cx, $cz, false);
					$chunk = $level->getChunk($cx, $cz, false);
					if($chunk === null){
						continue;
					}
				}
				for($sy = 0; $sy < 8; ++$sy){
					$sub = $chunk->getSubChunk($sy);
					if($sub->isEmpty(false)){
						continue;
					}
					$layers = $sub->getBlockLayers();
					if(!isset($layers[0])){
						continue;
					}
					$hasPortal = false;
					foreach($layers[0]->getPalette() as $entry){
						if(($entry >> Block::INTERNAL_METADATA_BITS) === Block::PORTAL){
							$hasPortal = true;
							break;
						}
					}
					if(!$hasPortal){
						continue;
					}
					$baseX = $cx << 4;
					$baseY = $sy << 4;
					$baseZ = $cz << 4;
					for($lx = 0; $lx < 16; ++$lx){
						$wx = $baseX + $lx;
						$dx = $wx - $targetX;
						for($lz = 0; $lz < 16; ++$lz){
							$wz = $baseZ + $lz;
							$dz = $wz - $targetZ;
							$hDist = ($dx * $dx) + ($dz * $dz);
							if($hDist > $rSqLimit){
								continue;
							}
							for($ly = 0; $ly < 16; ++$ly){
								if($sub->getBlockId($lx, $ly, $lz) === Block::PORTAL){
									$py = $baseY + $ly;
									while($py > 2 && $level->getBlockIdAt($wx, $py - 1, $wz) === Block::PORTAL){
										--$py;
									}
									$dist = $hDist + (($py - $refY) * ($py - $refY));
									if($dist < $bestDist){
										$bestDist = $dist;
										$bestPos = new Position($wx + 0.5, (float) $py, $wz + 0.5, $level);
									}
									break;
								}
							}
						}
					}
				}
			}
		}

		return $bestPos;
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
