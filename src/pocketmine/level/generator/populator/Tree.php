<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\level\generator\populator;

use pocketmine\block\Block;
use pocketmine\block\Sapling;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\object\Tree as ObjectTree;
use pocketmine\utils\Random;
use function min;

class Tree extends Populator{
	private $level;
	private $randomAmount = 1;
	private $baseAmount = 0;

	private $type;

	public function __construct($type = Sapling::OAK){
		$this->type = $type;
	}

	public function setRandomAmount($amount){
		$this->randomAmount = $amount;
	}

	public function setBaseAmount($amount){
		$this->baseAmount = $amount;
	}

	public function populate(ChunkManager $level, int $chunkX, int $chunkZ, Random $random){
		$this->level = $level;
		$amount = $random->nextRange(0, $this->randomAmount) + $this->baseAmount;
		for($i = 0; $i < $amount; ++$i){
			$x = $random->nextRange($chunkX << 4, ($chunkX << 4) + 15);
			$z = $random->nextRange($chunkZ << 4, ($chunkZ << 4) + 15);
			$y = $this->getHighestWorkableBlock($x, $z);
			if($y === -1 or $y >= min(114, $this->level->getWorldHeight() - 13)){
				continue;
			}
			ObjectTree::growTree($this->level, $x, $y, $z, $random, $this->type);
		}
	}

	private function getHighestWorkableBlock(int $x, int $z) : int{
		$maxY = $this->level->getWorldHeight() - 1;
		$chunk = $this->level->getChunk($x >> 4, $z >> 4);
		$start = $chunk !== null ? ($chunk->getHighestBlockAt($x & 0x0f, $z & 0x0f) + 2) : $maxY;
		if($start > $maxY){
			$start = $maxY;
		}
		for($y = $start; $y > 0; --$y){
			$b = $this->level->getBlockIdAt($x, $y, $z);
			if($b === Block::DIRT or $b === Block::GRASS or $b === Block::PODZOL){
				break;
			}elseif($b !== Block::AIR and $b !== Block::SNOW_LAYER){
				return -1;
			}
		}

		return $y <= 0 ? -1 : ++$y;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
