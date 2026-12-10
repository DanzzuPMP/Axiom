<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\level\generator\populator;

use pocketmine\block\Block;
use pocketmine\level\biome\Biome;
use pocketmine\level\ChunkManager;
use pocketmine\utils\Random;
use function method_exists;

/**
 * Generates natural underwater ocean bed variety: irregular kelp/seagrass leaf
 * stalks, mossy boulder outcrops, clay/gravel/sand bed drifts, and rare deep
 * hydrothermal prismarine vents inside deep Axiom ocean basins.
 */
class OceanReef extends Populator{

	private function put($chunk, int $x, int $y, int $z, int $id, int $meta, int $wh) : void{
		if($x < 0 or $x > 15 or $z < 0 or $z > 15 or $y < 2 or $y >= $wh - 2){
			return;
		}
		$cur = $chunk->getBlockId($x, $y, $z);
		if($cur === Block::STILL_WATER or $cur === Block::WATER){
			$chunk->setBlockId($x, $y, $z, $id);
			$chunk->setBlockData($x, $y, $z, $meta);
		}
	}

	private function floorAt($chunk, int $x, int $z, int $wh) : int{
		for($y = $wh; $y > 1; --$y){
			$id = $chunk->getBlockId($x, $y, $z);
			if($id !== Block::STILL_WATER and $id !== Block::WATER and $id !== Block::AIR){
				return $y;
			}
		}
		return -1;
	}

	public function populate(ChunkManager $level, int $chunkX, int $chunkZ, Random $random){
		$chunk = $level->getChunk($chunkX, $chunkZ);
		if($chunk === null){
			return;
		}
		$wh = method_exists($level, "getWaterHeight") ? (int) $level->getWaterHeight() : 62;

		// 1. Organic underwater kelp-like foliage stalks & gravel/clay seabed patches
		$kelpClusters = $random->nextRange(1, 3);
		for($c = 0; $c < $kelpClusters; ++$c){
			$cx = $random->nextRange(2, 13);
			$cz = $random->nextRange(2, 13);
			if($chunk->getBiomeId($cx, $cz) !== Biome::OCEAN){
				continue;
			}
			$fy = $this->floorAt($chunk, $cx, $cz, $wh);
			if($fy < 12 or $fy > $wh - 5){
				continue;
			}
			$count = $random->nextRange(4, 10);
			for($i = 0; $i < $count; ++$i){
				$x = $cx + $random->nextRange(-3, 3);
				$z = $cz + $random->nextRange(-3, 3);
				if($x < 0 or $x > 15 or $z < 0 or $z > 15){
					continue;
				}
				if($chunk->getBiomeId($x, $z) !== Biome::OCEAN){
					continue;
				}
				$y = $this->floorAt($chunk, $x, $z, $wh);
				if($y < 10 or $y > $wh - 5){
					continue;
				}
				$g = $chunk->getBlockId($x, $y, $z);
				if($g !== Block::SAND and $g !== Block::GRAVEL and $g !== Block::DIRT and $g !== Block::CLAY_BLOCK){
					continue;
				}
				// Natural undulating kelp stalks (Oak/Spruce leaves underwater, height 2..5)
				$stalkH = $random->nextRange(1, 4);
				$leafMeta = $random->nextRange(0, 1);
				for($h = 1; $h <= $stalkH; ++$h){
					$this->put($chunk, $x, $y + $h, $z, Block::LEAVES, $leafMeta, $wh);
				}
			}
		}

		// 2. Subtle natural stone/mossy boulder outcrops & rare deep trench thermal vents (Y <= 38)
		if($random->nextRange(0, 4) !== 0){
			return;
		}
		$ox = $random->nextRange(3, 12);
		$oz = $random->nextRange(3, 12);
		if($chunk->getBiomeId($ox, $oz) !== Biome::OCEAN){
			return;
		}
		$oy = $this->floorAt($chunk, $ox, $oz, $wh);
		if($oy < 10 or $oy > $wh - 12){
			return;
		}

		$isDeepVent = $oy <= 38 && $random->nextRange(0, 2) === 0;
		for($dx = -2; $dx <= 2; ++$dx){
			for($dz = -2; $dz <= 2; ++$dz){
				$x = $ox + $dx;
				$z = $oz + $dz;
				if($x < 0 or $x > 15 or $z < 0 or $z > 15){
					continue;
				}
				if(($dx * $dx + $dz * $dz) > 4 or $random->nextRange(0, 2) === 0){
					continue;
				}
				$y = $this->floorAt($chunk, $x, $z, $wh);
				if($y < 10 or $y > $wh - 10){
					continue;
				}
				$height = ($dx === 0 && $dz === 0) ? 2 : 1;
				for($h = 1; $h <= $height; ++$h){
					if($isDeepVent){
						$blk = ($dx === 0 && $dz === 0 && $h === 1) ? Block::SEA_LANTERN : Block::PRISMARINE;
						$meta = ($blk === Block::PRISMARINE) ? $random->nextRange(0, 1) : 0;
					}else{
						$blk = ($random->nextRange(0, 2) === 0) ? Block::MOSSY_COBBLESTONE : Block::COBBLESTONE;
						$meta = 0;
					}
					$this->put($chunk, $x, $y + $h, $z, $blk, $meta, $wh);
				}
			}
		}
	}
}

/* Based on PocketMine-MP / Borneo Harvest (LGPL-3.0) */
