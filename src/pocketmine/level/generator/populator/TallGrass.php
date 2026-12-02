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

class TallGrass extends Populator{
	private $level;
	private $randomAmount = 1;
	private $baseAmount = 0;

	public function setRandomAmount($amount){
		$this->randomAmount = $amount;
	}

	public function setBaseAmount($amount){
		$this->baseAmount = $amount;
	}

	public function populate(ChunkManager $level, int $chunkX, int $chunkZ, Random $random){
		$this->level = $level;
		$chunk = $level->getChunk($chunkX, $chunkZ);
		if($chunk === null){
			return;
		}
		$amount = $random->nextRange(0, $this->randomAmount) + $this->baseAmount;
		for($i = 0; $i < $amount; ++$i){
			$x = $random->nextRange($chunkX * 16, $chunkX * 16 + 15);
			$z = $random->nextRange($chunkZ * 16, $chunkZ * 16 + 15);
			$colBiome = $chunk->getBiomeId($x & 0x0f, $z & 0x0f);
			if($colBiome === Biome::DESERT or $colBiome === Biome::ICE_PLAINS or $colBiome === Biome::OCEAN){
				continue;
			}
			$y = $this->getHighestWorkableBlock($x, $z);

			if($y !== -1 and $this->canTallGrassStay($x, $y, $z)){
				$this->level->setBlockIdAt($x, $y, $z, Block::TALL_GRASS);
				$this->level->setBlockDataAt($x, $y, $z, 1);
			}
		}
	}

	private function canTallGrassStay(int $x, int $y, int $z) : bool{
		$b = $this->level->getBlockIdAt($x, $y, $z);
		$below = $this->level->getBlockIdAt($x, $y - 1, $z);
		return ($b === Block::AIR or $b === Block::SNOW_LAYER) and ($below === Block::GRASS or $below === Block::PODZOL);
	}

	private function getHighestWorkableBlock(int $x, int $z) : int{
		$maxY = $this->level->getWorldHeight() - 1;
		$chunk = $this->level->getChunk($x >> 4, $z >> 4);
		$start = $chunk !== null ? ($chunk->getHighestBlockAt($x & 0x0f, $z & 0x0f) + 2) : $maxY;
		if($start > $maxY){
			$start = $maxY;
		}
		for($y = $start; $y >= 0; --$y){
			$b = $this->level->getBlockIdAt($x, $y, $z);
			if($b !== Block::AIR and $b !== Block::LEAVES and $b !== Block::LEAVES2 and $b !== Block::SNOW_LAYER){
				break;
			}
		}

		return $y <= 0 ? -1 : ++$y;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
