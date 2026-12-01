<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\level\generator\object;

use pocketmine\block\Block;
use pocketmine\block\BlockFactory;
use pocketmine\block\Wood;
use pocketmine\level\ChunkManager;
use pocketmine\utils\Random;
use function abs;
use function cos;
use function max;
use function min;
use function round;
use function sin;
use const M_PI;

class BigTree extends Tree{

	public function __construct(){
		$this->trunkBlock = Block::LOG;
		$this->leafBlock = Block::LEAVES;
		$this->type = Wood::OAK;
		$this->treeHeight = 11;
	}

	public function canPlaceObject(ChunkManager $level, int $x, int $y, int $z, Random $random) : bool{
		$this->treeHeight = $random->nextRange(9, 13);
		if($y < 2 || $y + $this->treeHeight + 4 >= $level->getWorldHeight()){
			return false;
		}
		for($yy = 1; $yy <= $this->treeHeight; ++$yy){
			$r = $yy >= 4 ? 2 : 0;
			for($xx = -$r; $xx <= $r; ++$xx){
				for($zz = -$r; $zz <= $r; ++$zz){
					if(!isset($this->overridable[$level->getBlockIdAt($x + $xx, $y + $yy, $z + $zz)])){
						return false;
					}
				}
			}
		}
		return true;
	}

	public function placeObject(ChunkManager $level, int $x, int $y, int $z, Random $random){
		$trunkTop = $y + (int) round($this->treeHeight * 0.72);
		for($yy = $y; $yy <= $trunkTop; ++$yy){
			$level->setBlockIdAt($x, $yy, $z, $this->trunkBlock);
			$level->setBlockDataAt($x, $yy, $z, $this->type);
		}
		if($level->getBlockIdAt($x, $y - 1, $z) === Block::GRASS || $level->getBlockIdAt($x, $y - 1, $z) === Block::PODZOL){
			$level->setBlockIdAt($x, $y - 1, $z, Block::DIRT);
			$level->setBlockDataAt($x, $y - 1, $z, 0);
		}

		// Top crown blob
		$this->placeLeafBlob($level, $x, $y + $this->treeHeight - 1, $z, 3);

		// Generate 3 to 5 diagonal oak branches with leaf clusters
		$branchCount = $random->nextRange(3, 5);
		$baseAngle = ($random->nextFloat()) * M_PI * 2.0;
		for($i = 0; $i < $branchCount; ++$i){
			$angle = $baseAngle + ($i * (M_PI * 2.0 / $branchCount)) + ($random->nextFloat() - 0.5) * 0.6;
			$startY = $y + $random->nextRange(4, max(5, (int) ($this->treeHeight * 0.65)));
			$len = $random->nextRange(3, 5);
			$dx = cos($angle);
			$dz = sin($angle);
			$axisMeta = abs($dx) > abs($dz) ? ($this->type | 0x04) : ($this->type | 0x08);
			$endX = $x;
			$endY = $startY;
			$endZ = $z;
			for($step = 1; $step <= $len; ++$step){
				$bx = (int) round($x + $dx * $step);
				$by = min($level->getWorldHeight() - 4, $startY + (int) round($step * 0.65));
				$bz = (int) round($z + $dz * $step);
				$cur = $level->getBlockIdAt($bx, $by, $bz);
				if($cur === Block::AIR || $cur === Block::LEAVES || $cur === Block::LEAVES2 || $cur === Block::SNOW_LAYER){
					$level->setBlockIdAt($bx, $by, $bz, $this->trunkBlock);
					$level->setBlockDataAt($bx, $by, $bz, $step === 1 ? $this->type : $axisMeta);
				}
				$endX = $bx;
				$endY = $by;
				$endZ = $bz;
			}
			$this->placeLeafBlob($level, $endX, $endY, $endZ, 2);
		}
	}

	private function placeLeafBlob(ChunkManager $level, int $cx, int $cy, int $cz, int $radius) : void{
		for($yy = -1; $yy <= 2; ++$yy){
			$r = ($yy === 2 || $yy === -1) ? max(1, $radius - 1) : $radius;
			for($xx = -$r; $xx <= $r; ++$xx){
				for($zz = -$r; $zz <= $r; ++$zz){
					if(($xx * $xx + $zz * $zz) > ($r * $r + 1)){
						continue;
					}
					$by = $cy + $yy;
					if($by <= 1 || $by >= $level->getWorldHeight()){
						continue;
					}
					$existing = $level->getBlockIdAt($cx + $xx, $by, $cz + $zz);
					if(!BlockFactory::$solid[$existing]){
						$level->setBlockIdAt($cx + $xx, $by, $cz + $zz, $this->leafBlock);
						$level->setBlockDataAt($cx + $xx, $by, $cz + $zz, $this->type);
					}
				}
			}
		}
	}
}
