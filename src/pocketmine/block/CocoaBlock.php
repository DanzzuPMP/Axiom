<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\block;

use pocketmine\event\block\BlockGrowEvent;
use pocketmine\item\Item;
use pocketmine\item\ItemFactory;
use pocketmine\math\AxisAlignedBB;
use pocketmine\math\Vector3;
use pocketmine\Player;
use function mt_rand;

class CocoaBlock extends Transparent{

	protected $id = self::COCOA_BLOCK;

	private const FACE_TO_META = [
		Vector3::SIDE_NORTH => 0,
		Vector3::SIDE_EAST => 1,
		Vector3::SIDE_SOUTH => 2,
		Vector3::SIDE_WEST => 3
	];

	private const META_TO_LOG_SIDE = [
		0 => Vector3::SIDE_SOUTH,
		1 => Vector3::SIDE_WEST,
		2 => Vector3::SIDE_NORTH,
		3 => Vector3::SIDE_EAST
	];

	public function __construct(int $meta = 0){
		$this->meta = $meta;
	}

	public function getName() : string{
		return "Cocoa Block";
	}

	public function getHardness() : float{
		return 0.2;
	}

	public function getToolType() : int{
		return BlockToolType::TYPE_AXE;
	}

	public function canPassThrough() : bool{
		return false;
	}

	public function place(Item $item, Block $blockReplace, Block $blockClicked, int $face, Vector3 $clickVector, Player $player = null) : bool{
		if(!isset(self::FACE_TO_META[$face])){
			return false;
		}
		if($blockClicked->getId() === self::WOOD && ($blockClicked->getDamage() & 0x03) === Wood::JUNGLE){
			$this->meta = self::FACE_TO_META[$face];
			return $this->getLevelNonNull()->setBlock($blockReplace, $this, true, true);
		}
		return false;
	}

	public function onNearbyBlockChange() : void{
		$attached = $this->getSide(self::META_TO_LOG_SIDE[$this->meta & 0x03]);
		if($attached->getId() !== self::WOOD || ($attached->getDamage() & 0x03) !== Wood::JUNGLE){
			$this->getLevelNonNull()->useBreakOn($this);
		}
	}

	public function ticksRandomly() : bool{
		return true;
	}

	public function onRandomTick() : void{
		$age = ($this->meta & 0x0c) >> 2;
		if($age < 2 && mt_rand(0, 4) === 0){
			$block = clone $this;
			$block->meta += 4;
			$ev = new BlockGrowEvent($this, $block);
			$ev->call();
			if(!$ev->isCancelled()){
				$this->getLevelNonNull()->setBlock($this, $ev->getNewState(), true, true);
			}
		}
	}

	public function onActivate(Item $item, Player $player = null) : bool{
		$age = ($this->meta & 0x0c) >> 2;
		if($age < 2 && $item->getId() === Item::DYE && $item->getDamage() === 0x0F){
			$block = clone $this;
			$block->meta += 4;
			$ev = new BlockGrowEvent($this, $block);
			$ev->call();
			if(!$ev->isCancelled()){
				$this->getLevelNonNull()->setBlock($this, $ev->getNewState(), true, true);
			}
			$item->pop();
			return true;
		}
		return false;
	}

	public function getDropsForCompatibleTool(Item $item) : array{
		$age = ($this->meta & 0x0c) >> 2;
		return [
			ItemFactory::get(Item::DYE, 3, $age >= 2 ? 3 : 1)
		];
	}

	public function getPickedItem() : Item{
		return ItemFactory::get(Item::DYE, 3);
	}

	protected function recalculateBoundingBox() : ?AxisAlignedBB{
		$age = ($this->meta & 0x0c) >> 2;
		$size = (4 + $age * 2) / 16;
		$height = (5 + $age * 2) / 16;
		$half = $size / 2;
		$minY = (12 - (5 + $age * 2)) / 16;
		$maxY = 12 / 16;
		return match($this->meta & 0x03){
			0 => new AxisAlignedBB(0.5 - $half, $minY, (15 - (4 + $age * 2)) / 16, 0.5 + $half, $maxY, 15 / 16),
			1 => new AxisAlignedBB(1 / 16, $minY, 0.5 - $half, (1 + 4 + $age * 2) / 16, $maxY, 0.5 + $half),
			2 => new AxisAlignedBB(0.5 - $half, $minY, 1 / 16, 0.5 + $half, $maxY, (1 + 4 + $age * 2) / 16),
			default => new AxisAlignedBB((15 - (4 + $age * 2)) / 16, $minY, 0.5 - $half, 15 / 16, $maxY, 0.5 + $half),
		};
	}

	public function isAffectedBySilkTouch() : bool{
		return false;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
