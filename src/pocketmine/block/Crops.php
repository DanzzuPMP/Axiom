<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\block;

use pocketmine\event\block\BlockGrowEvent;
use pocketmine\item\Item;
use pocketmine\math\Vector3;
use pocketmine\Player;
use function mt_rand;

abstract class Crops extends Flowable{

	public function place(Item $item, Block $blockReplace, Block $blockClicked, int $face, Vector3 $clickVector, Player $player = null) : bool{
		if($blockReplace->getSide(Vector3::SIDE_DOWN)->getId() === Block::FARMLAND){
			$this->getLevelNonNull()->setBlock($blockReplace, $this, true, true);

			return true;
		}

		return false;
	}

	public function onActivate(Item $item, Player $player = null) : bool{
		if($this->meta < 7 and $item->getId() === Item::DYE and $item->getDamage() === 0x0F){ 
			$block = clone $this;
			$block->meta += mt_rand(2, 5);
			if($block->meta > 7){
				$block->meta = 7;
			}

			$ev = new BlockGrowEvent($this, $block);
			$ev->call();
			if(!$ev->isCancelled()){
				$this->getLevelNonNull()->setBlock($this, $ev->getNewState(), true, true);
			}

			$item->count--;

			return true;
		}

		return false;
	}

	public function onNearbyBlockChange() : void{
		if($this->getSide(Vector3::SIDE_DOWN)->getId() !== Block::FARMLAND){
			$this->getLevelNonNull()->useBreakOn($this);
		}
	}

	public function ticksRandomly() : bool{
		return true;
	}

	/**
	 * Vanilla-like growth gate: requires light >= 9 above the crop and scales probability
	 * by farmland hydration, neighboring farmland tiles, and nearby competing rows.
	 */
	protected function canGrowOnRandomTick() : bool{
		$level = $this->getLevelNonNull();
		if($level->getFullLightAt($this->x, $this->y, $this->z) < 9){
			return false;
		}

		$points = 1.0;
		$downY = $this->y - 1;
		for($dx = -1; $dx <= 1; ++$dx){
			for($dz = -1; $dz <= 1; ++$dz){
				$soil = $level->getBlockAt($this->x + $dx, $downY, $this->z + $dz);
				if($soil->getId() === self::FARMLAND){
					$soilPoints = $soil->getDamage() > 0 ? 3.0 : 1.0;
					$points += ($dx === 0 && $dz === 0) ? $soilPoints : ($soilPoints * 0.25);
				}
			}
		}

		$hasX = $level->getBlockIdAt($this->x - 1, $this->y, $this->z) === $this->id || $level->getBlockIdAt($this->x + 1, $this->y, $this->z) === $this->id;
		$hasZ = $level->getBlockIdAt($this->x, $this->y, $this->z - 1) === $this->id || $level->getBlockIdAt($this->x, $this->y, $this->z + 1) === $this->id;
		if($hasX && $hasZ){
			$points *= 0.5;
		}elseif(
			$level->getBlockIdAt($this->x - 1, $this->y, $this->z - 1) === $this->id ||
			$level->getBlockIdAt($this->x + 1, $this->y, $this->z - 1) === $this->id ||
			$level->getBlockIdAt($this->x - 1, $this->y, $this->z + 1) === $this->id ||
			$level->getBlockIdAt($this->x + 1, $this->y, $this->z + 1) === $this->id
		){
			$points *= 0.5;
		}

		$chance = (int) (25.0 / $points);
		if($chance < 2){
			$chance = 2;
		}

		return mt_rand(0, $chance) === 0;
	}

	public function onRandomTick() : void{
		if($this->meta < 0x07 && $this->canGrowOnRandomTick()){
			$block = clone $this;
			++$block->meta;
			$ev = new BlockGrowEvent($this, $block);
			$ev->call();
			if(!$ev->isCancelled()){
				$this->getLevelNonNull()->setBlock($this, $ev->getNewState(), true, true);
			}
		}
	}

	public function isAffectedBySilkTouch() : bool{
		return false;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
