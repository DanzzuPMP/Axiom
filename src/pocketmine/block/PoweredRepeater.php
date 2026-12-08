<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\block;

use pocketmine\item\Item;
use pocketmine\math\Vector3;
use pocketmine\Player;

class PoweredRepeater extends RedstoneSource{
	protected $id = self::POWERED_REPEATER;

	public const ACTION_ACTIVATE = "Repeater Activate";
	public const ACTION_DEACTIVATE = "Repeater Deactivate";

	public function __construct(int $meta = 0){
		$this->meta = $meta;
	}

	public function getName() : string{
		return "Powered Repeater";
	}

	public function getStrength() : int{
		return 15;
	}

	public function getDirection() : int{
		$direction = 0;
		switch($this->meta % 4){
			case 0:
				$direction = 3;
				break;
			case 1:
				$direction = 4;
				break;
			case 2:
				$direction = 2;
				break;
			case 3:
				$direction = 5;
				break;
		}
		return $direction;
	}

	public function getOppositeDirection() : int{
		return static::getOppositeSide($this->getDirection());
	}

	public function getDelayLevel() : float{
		return round(($this->meta - ($this->meta % 4)) / 4) + 1;
	}

	public function canCalc() : bool{
		return $this->canCalcEssential();
	}

	public function isActivated(Block $from = null) : bool{
		if(!$from instanceof Block){
			return false;
		}else{
			if($this->y !== $from->y){
				return false;
			}
			if($from->equals($this->getSide($this->getOppositeDirection()))){
				return true;
			}
			return false;
		}
	}

	public function activate(array $ignore = []){
		if($this->canCalc()){
			if($this->id !== self::POWERED_REPEATER){
				$this->id = self::POWERED_REPEATER;
				$this->getLevelNonNull()->setBlock($this, $this, true, true);
			}
			$this->getLevelNonNull()->setBlockTempData($this, self::ACTION_ACTIVATE);
			$this->getLevelNonNull()->scheduleDelayedBlockUpdate($this, (int) $this->getDelayLevel() * 2);
		}
	}

	public function deactivate(array $ignore = []){
		if($this->canCalc()){
			if($this->id !== self::UNPOWERED_REPEATER){
				$this->id = self::UNPOWERED_REPEATER;
				$this->getLevelNonNull()->setBlock($this, $this, true, true);
			}
			$this->getLevelNonNull()->setBlockTempData($this, self::ACTION_DEACTIVATE);
			$this->getLevelNonNull()->scheduleDelayedBlockUpdate($this, (int) $this->getDelayLevel() * 2);
		}
	}

	public function deactivateImmediately() : void{
		$front = $this->getSide($this->getOppositeDirection());
		$this->deactivateBlock($front);
		if(!$front->isTransparent() && !$front instanceof RedstoneSource){
			$sides = [
				Vector3::SIDE_WEST,
				Vector3::SIDE_EAST,
				Vector3::SIDE_SOUTH,
				Vector3::SIDE_NORTH,
				Vector3::SIDE_UP,
				Vector3::SIDE_DOWN
			];
			$backOfFront = $this->getDirection();
			foreach($sides as $s){
				if($s !== $backOfFront){
					$this->deactivateBlock($front->getSide($s));
				}
			}
			$this->checkTorchOff($front, [$backOfFront]);
		}
		$this->deactivateBlock($this->getSide(Vector3::SIDE_DOWN, 2));
	}

	public function onScheduledUpdate() : void{
		$action = $this->getLevelNonNull()->getBlockTempData($this);
		if($action === self::ACTION_ACTIVATE){
			$front = $this->getSide($this->getOppositeDirection());
			$this->activateBlock($front);
			if(!$front->isTransparent() && !$front instanceof RedstoneSource){
				$sides = [
					Vector3::SIDE_WEST,
					Vector3::SIDE_EAST,
					Vector3::SIDE_SOUTH,
					Vector3::SIDE_NORTH,
					Vector3::SIDE_UP,
					Vector3::SIDE_DOWN
				];
				$backOfFront = $this->getDirection();
				foreach($sides as $s){
					if($s !== $backOfFront){
						$this->activateBlock($front->getSide($s));
					}
				}
				$this->checkTorchOn($front, [$backOfFront]);
			}
			$this->activateBlock($this->getSide(Vector3::SIDE_DOWN, 2));
		}elseif($action === self::ACTION_DEACTIVATE){
			$this->deactivateImmediately();
		}
		$this->getLevelNonNull()->setBlockTempData($this);
	}

	public function onActivate(Item $item, Player $player = null) : bool{
		$meta = $this->meta + 4;
		if($meta > 15){
			$this->meta = $this->meta % 4;
		}else{
		    $this->meta = $meta;
		}
		$this->getLevelNonNull()->setBlock($this, $this, true, true);

		return true;
	}

	public function place(Item $item, Block $blockReplace, Block $blockClicked, int $face, Vector3 $clickVector, Player $player = null) : bool{
		if($player instanceof Player){
			$this->meta = ((int) $player->getDirection() + 5) % 4;
		}

		$this->getLevelNonNull()->setBlock($this, $this, true, true);
		if($this->checkPower($this)){
			$this->activate();
		}

		return true;
	}

	public function onBreak(Item $item, Player $player = null) : bool{
		$this->getLevelNonNull()->setBlock($this, new Air(), true, true);
		$this->getLevelNonNull()->setBlockTempData($this);
		$this->deactivateImmediately();

		return true;
	}

	public function getDrops(Item $item) : array{
		return [
			Item::get(Item::REPEATER, 0, 1)
		];
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
