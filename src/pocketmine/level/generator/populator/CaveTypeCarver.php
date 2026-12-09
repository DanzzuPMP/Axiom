<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\level\generator\populator;

use pocketmine\block\Block;
use pocketmine\level\ChunkManager;
use pocketmine\utils\Random;
use function cos;
use function max;
use function min;
use function round;
use function sin;
use const M_PI;

/**
 * Generates themed underground cave chambers (adapted from Borneo harvest for Axiom worldgen mode).
 */
class CaveTypeCarver extends Populator{

	public function populate(ChunkManager $level, int $chunkX, int $chunkZ, Random $random){
		$chunk = $level->getChunk($chunkX, $chunkZ);
		if($chunk === null){
			return;
		}

		$seed = (int) ($level->getSeed() ^ ($chunkX * 73428767) ^ ($chunkZ * 912931));
		$r = new Random($seed);

		if($r->nextBoundedInt(100) >= 24){
			return;
		}

		$cx = $r->nextRange(5, 10);
		$cz = $r->nextRange(5, 10);
		$cy = $r->nextRange(17, 43);
		$roll = $r->nextBoundedInt(100);
		if($roll < 25){
			$type = 1;
		}elseif($roll < 43){
			$type = 2;
		}elseif($roll < 58){
			$type = 3;
		}elseif($roll < 70){
			$type = 4;
		}elseif($roll < 82){
			$type = 5;
		}elseif($roll < 92){
			$type = 6;
		}else{
			$type = 7;
		}

		$rx = $r->nextRange(5, 8);
		$rz = $r->nextRange(5, 8);
		$ry = $r->nextRange(3, 5);
		$this->carveEllipsoid($chunk, $cx, $cy, $cz, $rx, $ry, $rz);

		$tunnels = $r->nextRange(1, 2);
		for($t = 0; $t < $tunnels; ++$t){
			$angle = $r->nextFloat() * M_PI * 2.0;
			$length = $r->nextRange(5, 10);
			$radius = $r->nextRange(2, 3);
			for($step = 0; $step <= $length; ++$step){
				$tx = (int) round($cx + cos($angle) * $step);
				$tz = (int) round($cz + sin($angle) * $step);
				$ty = $cy + (int) round(sin($step * 0.55 + $t) * 1.5);
				$this->carveEllipsoid($chunk, $tx, $ty, $tz, $radius, 2, $radius);
			}
		}

		$this->decorateChamber($chunk, $cx, $cy, $cz, $rx, $ry, $rz, $type, $r);
	}

	private function carveEllipsoid($chunk, int $cx, int $cy, int $cz, int $rx, int $ry, int $rz) : void{
		for($x = max(1, $cx - $rx); $x <= min(14, $cx + $rx); ++$x){
			for($z = max(1, $cz - $rz); $z <= min(14, $cz + $rz); ++$z){
				for($y = max(6, $cy - $ry); $y <= min(58, $cy + $ry); ++$y){
					$dx = ($x - $cx) / max(1, $rx);
					$dy = ($y - $cy) / max(1, $ry);
					$dz = ($z - $cz) / max(1, $rz);
					if(($dx * $dx + $dy * $dy + $dz * $dz) > 1.0){
						continue;
					}
					$id = $chunk->getBlockId($x, $y, $z);
					if($id === Block::STONE || $id === Block::DIRT || $id === Block::GRASS || $id === Block::GRAVEL || $id === Block::SAND){
						$chunk->setBlockId($x, $y, $z, Block::AIR);
						$chunk->setBlockData($x, $y, $z, 0);
					}
				}
			}
		}
	}

	private function decorateChamber($chunk, int $cx, int $cy, int $cz, int $rx, int $ry, int $rz, int $type, Random $r) : void{
		for($x = max(1, $cx - $rx); $x <= min(14, $cx + $rx); ++$x){
			for($z = max(1, $cz - $rz); $z <= min(14, $cz + $rz); ++$z){
				$floorY = $cy - $ry - 1;
				$roofY = $cy + $ry + 1;
				$airY = $floorY + 1;

				$floorId = $chunk->getBlockId($x, $floorY, $z);
				$roofId = $chunk->getBlockId($x, $roofY, $z);

				if($floorId === Block::AIR || $chunk->getBlockId($x, $airY, $z) !== Block::AIR){
					continue;
				}

				switch($type){
					case 1:
						$chunk->setBlockId($x, $floorY, $z, $r->nextBoundedInt(3) === 0 ? Block::MOSS_STONE : Block::GRASS);
						$chunk->setBlockData($x, $floorY, $z, 0);
						if($r->nextBoundedInt(100) < 22){
							$chunk->setBlockId($x, $airY, $z, Block::TALL_GRASS);
							$chunk->setBlockData($x, $airY, $z, $r->nextBoundedInt(2) + 1);
						}
						break;
					case 2:
						$chunk->setBlockId($x, $floorY, $z, Block::STONE);
						$chunk->setBlockData($x, $floorY, $z, 1);
						if($r->nextBoundedInt(100) < 13){
							$h = $r->nextRange(2, 4);
							for($k = 0; $k < $h && $chunk->getBlockId($x, $airY + $k, $z) === Block::AIR; ++$k){
								$chunk->setBlockId($x, $airY + $k, $z, Block::COBBLESTONE_WALL);
								$chunk->setBlockData($x, $airY + $k, $z, 0);
							}
						}
						if($roofId !== Block::AIR && $r->nextBoundedInt(100) < 12){
							$chunk->setBlockId($x, $cy + $ry, $z, Block::COBBLESTONE_WALL);
							$chunk->setBlockData($x, $cy + $ry, $z, 0);
						}
						break;
					case 3:
						$chunk->setBlockId($x, $floorY, $z, Block::ICE);
						$chunk->setBlockData($x, $floorY, $z, 0);
						if($r->nextBoundedInt(100) < 12){
							$chunk->setBlockId($x, $airY, $z, Block::SNOW_LAYER);
							$chunk->setBlockData($x, $airY, $z, 0);
						}
						if($roofId !== Block::AIR && $r->nextBoundedInt(100) < 16){
							$chunk->setBlockId($x, $cy + $ry, $z, Block::PACKED_ICE);
							$chunk->setBlockData($x, $cy + $ry, $z, 0);
						}
						break;
					case 4:
						$chunk->setBlockId($x, $floorY, $z, Block::MYCELIUM);
						$chunk->setBlockData($x, $floorY, $z, 0);
						if($r->nextBoundedInt(100) < 9){
							$chunk->setBlockId($x, $airY, $z, $r->nextBoundedInt(2) === 0 ? Block::BROWN_MUSHROOM : Block::RED_MUSHROOM);
							$chunk->setBlockData($x, $airY, $z, 0);
						}
						break;
					case 5:
						$chunk->setBlockId($x, $floorY, $z, $r->nextBoundedInt(3) === 0 ? Block::OBSIDIAN : Block::COAL_BLOCK);
						$chunk->setBlockData($x, $floorY, $z, 0);
						if($r->nextBoundedInt(100) < 4){
							$chunk->setBlockId($x, $airY, $z, Block::GLOWSTONE);
							$chunk->setBlockData($x, $airY, $z, 0);
						}
						break;
					case 6:
						$chunk->setBlockId($x, $floorY, $z, Block::STAINED_CLAY);
						$chunk->setBlockData($x, $floorY, $z, 10);
						if($r->nextBoundedInt(100) < 7){
							$chunk->setBlockId($x, $airY, $z, Block::STAINED_GLASS);
							$chunk->setBlockData($x, $airY, $z, 10);
						}
						break;
					case 7:
						$chunk->setBlockId($x, $floorY, $z, Block::CLAY_BLOCK);
						$chunk->setBlockData($x, $floorY, $z, 0);
						if($r->nextBoundedInt(100) < 55){
							$chunk->setBlockId($x, $airY, $z, Block::STILL_WATER);
							$chunk->setBlockData($x, $airY, $z, 0);
						}
						break;
				}
			}
		}
	}
}

/* Based on PocketMine-MP / Borneo Harvest (LGPL-3.0) */
