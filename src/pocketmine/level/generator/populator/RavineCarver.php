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
use function floor;
use function max;
use function min;
use function sin;
use const M_PI;

/**
 * Deterministic cross-chunk canyon/ravine carver (adapted from Borneo harvest for Axiom worldgen mode).
 */
class RavineCarver extends Populator{

	private static function hash(int $a, int $b, int $seed) : int{
		$h = ((($a & 0xffff) * 73856093) ^ (($b & 0xffff) * 19349663) ^ (($seed & 0xffffff) * 83492791) ^ 7919) & 0x7fffffff;
		$h = ((($h >> 15) ^ $h) * 2246822519) & 0x7fffffff;
		$h ^= $h >> 13;
		return $h & 0x7fffffff;
	}

	public function populate(ChunkManager $level, int $chunkX, int $chunkZ, Random $random){
		$chunk = $level->getChunk($chunkX, $chunkZ);
		if($chunk === null){
			return;
		}
		$seed = $level->getSeed();
		for($sx = $chunkX - 8; $sx <= $chunkX + 8; ++$sx){
			for($sz = $chunkZ - 8; $sz <= $chunkZ + 8; ++$sz){
				$r = new Random(self::hash($sx, $sz, $seed));
				if($r->nextRange(0, 49) !== 0){
					continue;
				}
				$x = (float) ($sx * 16 + $r->nextRange(0, 15));
				$y = (float) ($r->nextRange(0, $r->nextRange(0, 39) + 8) + 20);
				$z = (float) ($sz * 16 + $r->nextRange(0, 15));
				$yaw = $r->nextFloat() * M_PI * 2.0;
				$pitch = (($r->nextFloat() - 0.5) * 2.0) / 8.0;
				$width = ($r->nextFloat() * 2.0 + $r->nextFloat()) * 2.0;
				$this->tunnel($chunk, $chunkX, $chunkZ, $r, $x, $y, $z, $width, $yaw, $pitch);
			}
		}
	}

	private function tunnel($chunk, int $chunkX, int $chunkZ, Random $r, float $x, float $y, float $z, float $width, float $yaw, float $pitch) : void{
		$steps = 112 - $r->nextRange(0, 27);
		$rs = [];
		$f = 1.0;
		for($j = 0; $j < 128; ++$j){
			if($j === 0 or $r->nextRange(0, 2) === 0){
				$f = 1.0 + $r->nextFloat() * $r->nextFloat();
			}
			$rs[$j] = $f * $f;
		}
		$f3 = 0.0;
		$f4 = 0.0;
		$cx0 = (float) ($chunkX * 16 + 8);
		$cz0 = (float) ($chunkZ * 16 + 8);
		for($k = 0; $k < $steps; ++$k){
			$d6 = 1.5 + sin($k * M_PI / $steps) * $width;
			$d7 = $d6 * 3.0;
			$d6 *= $r->nextFloat() * 0.25 + 0.75;
			$d7 *= $r->nextFloat() * 0.25 + 0.75;
			$cp = cos($pitch);
			$x += cos($yaw) * $cp;
			$y += sin($pitch);
			$z += sin($yaw) * $cp;
			$pitch *= 0.7;
			$pitch += $f4 * 0.05;
			$yaw += $f3 * 0.05;
			$f4 *= 0.8;
			$f3 *= 0.5;
			$f4 += ($r->nextFloat() - $r->nextFloat()) * $r->nextFloat() * 2.0;
			$f3 += ($r->nextFloat() - $r->nextFloat()) * $r->nextFloat() * 4.0;
			if($r->nextRange(0, 3) === 0){
				continue;
			}
			$dx = $x - $cx0;
			$dz = $z - $cz0;
			$left = $steps - $k;
			$lim = $width + 18.0;
			if($dx * $dx + $dz * $dz - $left * $left > $lim * $lim){
				return;
			}
			if($x < $cx0 - 16.0 - $d6 * 2.0 or $x > $cx0 + 16.0 + $d6 * 2.0 or $z < $cz0 - 16.0 - $d6 * 2.0 or $z > $cz0 + 16.0 + $d6 * 2.0){
				continue;
			}
			$minX = max(0, (int) floor($x - $d6) - $chunkX * 16 - 1);
			$maxX = min(16, (int) floor($x + $d6) - $chunkX * 16 + 1);
			$minY = max(2, (int) floor($y - $d7) - 1);
			$maxY = min(120, (int) floor($y + $d7) + 1);
			$minZ = max(0, (int) floor($z - $d6) - $chunkZ * 16 - 1);
			$maxZ = min(16, (int) floor($z + $d6) - $chunkZ * 16 + 1);
			if($minX >= $maxX or $minZ >= $maxZ or $minY >= $maxY){
				continue;
			}
			$water = false;
			for($lx = $minX; $lx < $maxX and !$water; ++$lx){
				for($lz = $minZ; $lz < $maxZ and !$water; ++$lz){
					for($ly = min(126, $maxY + 1); $ly >= max(1, $minY - 1); --$ly){
						$id = $chunk->getBlockId($lx, $ly, $lz);
						if($id === Block::WATER or $id === Block::STILL_WATER){
							$water = true;
							break;
						}
					}
				}
			}
			if($water){
				continue;
			}
			for($lx = $minX; $lx < $maxX; ++$lx){
				$dxn = (($lx + $chunkX * 16 + 0.5) - $x) / $d6;
				for($lz = $minZ; $lz < $maxZ; ++$lz){
					$dzn = (($lz + $chunkZ * 16 + 0.5) - $z) / $d6;
					if($dxn * $dxn + $dzn * $dzn >= 1.0){
						continue;
					}
					$hasGrass = false;
					for($ly = $maxY - 1; $ly >= $minY; --$ly){
						$dyn = (($ly + 0.5) - $y) / $d7;
						if(($dxn * $dxn + $dzn * $dzn) * $rs[$ly] + $dyn * $dyn / 6.0 >= 1.0){
							continue;
						}
						$id = $chunk->getBlockId($lx, $ly, $lz);
						if($id === Block::GRASS){
							$hasGrass = true;
						}
						if($id === Block::AIR or $id === Block::BEDROCK or ($id >= Block::WATER and $id <= Block::STILL_LAVA)){
							continue;
						}
						if($ly < 10){
							$chunk->setBlockId($lx, $ly, $lz, Block::STILL_LAVA);
						}else{
							$chunk->setBlockId($lx, $ly, $lz, Block::AIR);
							if($hasGrass and $chunk->getBlockId($lx, $ly - 1, $lz) === Block::DIRT){
								$chunk->setBlockId($lx, $ly - 1, $lz, Block::GRASS);
							}
						}
						$chunk->setBlockData($lx, $ly, $lz, 0);
					}
				}
			}
		}
	}
}

/* Based on PocketMine-MP / Borneo Harvest (LGPL-3.0) */
