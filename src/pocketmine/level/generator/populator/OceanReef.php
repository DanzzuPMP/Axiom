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
use function max;
use function method_exists;
use function min;
use function sqrt;

/**
 * Adds natural submarine prismarine/sponge/clay reefs inside Axiom deep ocean basins
 * using cross-edition compatible native underwater blocks.
 */
class OceanReef extends Populator{

	private function put($chunk, int $x, int $y, int $z, int $id, int $meta, int $wh) : void{
		if($x < 0 or $x > 15 or $z < 0 or $z > 15 or $y < 2 or $y >= $wh){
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
		if($random->nextRange(0, 2) !== 0){
			return;
		}

		$cx = $random->nextRange(3, 12);
		$cz = $random->nextRange(3, 12);
		if($chunk->getBiomeId($cx, $cz) !== Biome::OCEAN){
			return;
		}
		$fy = $this->floorAt($chunk, $cx, $cz, $wh);
		if($fy < 14 or $fy > $wh - 6){
			return;
		}

		$radius = $random->nextRange(3, 5);
		for($x = $cx - $radius; $x <= $cx + $radius; ++$x){
			for($z = $cz - $radius; $z <= $cz + $radius; ++$z){
				if($x < 0 or $x > 15 or $z < 0 or $z > 15){
					continue;
				}
				$d = sqrt((float) (($x - $cx) * ($x - $cx) + ($z - $cz) * ($z - $cz))) / $radius;
				if($d > 1.0){
					continue;
				}
				$y = $this->floorAt($chunk, $x, $z, $wh);
				if($y < 12 or $y > $wh - 5){
					continue;
				}
				$g = $chunk->getBlockId($x, $y, $z);
				if($g !== Block::SAND and $g !== Block::GRAVEL and $g !== Block::DIRT and $g !== Block::CLAY_BLOCK){
					continue;
				}
				if($random->nextFloat() > (1.0 - $d) * 0.35 + 0.05){
					continue;
				}
				$roll = $random->nextRange(0, 99);
				if($roll < 15){
					$this->put($chunk, $x, $y + 1, $z, Block::SEA_LANTERN, 0, $wh);
				}elseif($roll < 45){
					$this->put($chunk, $x, $y + 1, $z, Block::PRISMARINE, $random->nextRange(0, 2), $wh);
				}elseif($roll < 62){
					$this->put($chunk, $x, $y + 1, $z, Block::SPONGE, 0, $wh);
				}else{
					$chunk->setBlockId($x, $y, $z, Block::CLAY_BLOCK);
					$chunk->setBlockData($x, $y, $z, 0);
				}
			}
		}
	}
}

/* Based on PocketMine-MP / Borneo Harvest (LGPL-3.0) */
