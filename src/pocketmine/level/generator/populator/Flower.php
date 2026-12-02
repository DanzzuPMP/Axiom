<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\level\generator\populator;

use pocketmine\block\BlockIds;
use pocketmine\block\Flower as FlowerBlock;
use pocketmine\level\biome\Biome;
use pocketmine\level\ChunkManager;
use pocketmine\utils\Random;
use function count;

class Flower extends Populator{
	private $level;
	private $randomAmount = 0;
	private $baseAmount = 8;

	private $flowerTypes = [];

	public function setRandomAmount($amount){
		$this->randomAmount = $amount;
	}

	public function setBaseAmount($amount){
		$this->baseAmount = $amount;
	}

	public function addType($type){
		$this->flowerTypes[] = $type;
	}

	public function getTypes(){
		return $this->flowerTypes;
	}

	public function populate(ChunkManager $level, int $chunkX, int $chunkZ, Random $random){
		$this->level = $level;
		$amount = $random->nextRange(0, $this->randomAmount + 1) + $this->baseAmount;
		if($amount <= 0){
			return;
		}
		$chunk = $level->getChunk($chunkX, $chunkZ);
		if($chunk === null){
			return;
		}

		if(count($this->flowerTypes) === 0){
			$this->addType([BlockIds::DANDELION, 0]);
			$this->addType([BlockIds::RED_FLOWER, FlowerBlock::TYPE_POPPY]);
		}

		$typeCount = count($this->flowerTypes);
		$baseX = $chunkX << 4;
		$baseZ = $chunkZ << 4;

		$clusters = $amount >= 6 ? 2 : 1;
		$perCluster = (int) (($amount + $clusters - 1) / $clusters);

		for($c = 0; $c < $clusters; ++$c){
			if($random->nextBoundedInt(3) === 0){
				continue;
			}
			$cx = $baseX + $random->nextRange(2, 13);
			$cz = $baseZ + $random->nextRange(2, 13);
			$primary = $this->flowerTypes[$random->nextBoundedInt($typeCount)];
			$secondary = $this->flowerTypes[$random->nextBoundedInt($typeCount)];

			for($i = 0; $i < $perCluster; ++$i){
				$x = $cx + $random->nextRange(-3, 3);
				$z = $cz + $random->nextRange(-3, 3);
				// Stay strictly inside target chunk to prevent cross-chunk border writes
				if($x < $baseX or $x > $baseX + 15 or $z < $baseZ or $z > $baseZ + 15){
					continue;
				}
				$colBiome = $chunk->getBiomeId($x & 0x0f, $z & 0x0f);
				if($colBiome === Biome::DESERT or $colBiome === Biome::ICE_PLAINS or $colBiome === Biome::OCEAN or $colBiome === Biome::RIVER){
					continue;
				}
				$y = $this->getHighestWorkableBlock($x, $z);
				if($y !== -1 and $this->canFlowerStay($x, $y, $z)){
					$chosen = $random->nextBoundedInt(4) === 0 ? $secondary : $primary;
					$this->level->setBlockIdAt($x, $y, $z, $chosen[0]);
					$this->level->setBlockDataAt($x, $y, $z, $chosen[1]);
				}
			}
		}
	}

	private function canFlowerStay(int $x, int $y, int $z) : bool{
		$b = $this->level->getBlockIdAt($x, $y, $z);
		$below = $this->level->getBlockIdAt($x, $y - 1, $z);
		return ($b === BlockIds::AIR or $b === BlockIds::SNOW_LAYER) and ($below === BlockIds::GRASS or $below === BlockIds::PODZOL);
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
			if($b !== BlockIds::AIR and $b !== BlockIds::LEAVES and $b !== BlockIds::LEAVES2 and $b !== BlockIds::SNOW_LAYER){
				break;
			}
		}
		return $y <= 0 ? -1 : ++$y;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
