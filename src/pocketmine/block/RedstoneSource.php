<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\block;

use pocketmine\item\Item;
use pocketmine\level\Level;
use pocketmine\math\Vector3;
use pocketmine\Player;
use function in_array;

class RedstoneSource extends Flowable{
	protected $maxStrength = 15;
	protected $activated = false;

	public function getMaxStrength() : int{
		return $this->maxStrength;
	}

	public function isActivated(Block $from = null) : bool{
		return $this->activated;
	}

	public function canCalc() : bool{
		return $this->getLevelNonNull()->getServer()->redstoneEnabled;
	}

	public function canCalcEssential() : bool{
		$server = $this->getLevelNonNull()->getServer();
		return $server->redstoneEnabled || $server->essentialRedstoneEnabled;
	}

	public function place(Item $item, Block $blockReplace, Block $blockClicked, int $face, Vector3 $clickVector, Player $player = null) : bool{
		$place = $this->getLevelNonNull()->setBlock($this, $this, true);
		if($this->isActivated()){
			$this->activate();
		}

		return $place;
	}

	public function onBreak(Item $item, Player $player = null) : bool{
		$break = $this->getLevelNonNull()->setBlock($this, new Air(), true);
		if($this->isActivated()){
			$this->deactivate();
		}

		return $break;
	}

	public function activateBlockWithoutWire(Block $block) : void{
		if(($block instanceof Door) or ($block instanceof Trapdoor) or ($block instanceof FenceGate)){
			if(!$block->isOpened()){
				$block->onActivate(new Item(0));
			}
		}

		if($block->getId() === Block::TNT){
			$block->ignite();
		}

		if($block->getId() === Block::REDSTONE_LAMP){
			$block->turnOn();
		}

		if($block->getId() === Block::DROPPER or $block->getId() === Block::DISPENSER or $block->getId() === Block::PISTON or $block->getId() === Block::STICKY_PISTON){
			$block->activate();
		}

		if($block->getId() === Block::UNPOWERED_REPEATER){
			if($this->equals($block->getSide($block->getDirection()))){
				$block->activate();
			}
		}
	}

	public function activateBlock(Block $block) : void{
		$this->activateBlockWithoutWire($block);

		if($block->getId() === Block::REDSTONE_WIRE){
			$wire = $block;
			$wire->calcSignal($this->maxStrength, RedstoneWire::ON);
		}
	}

	public function deactivateBlock(Block $block) : void{
		$this->deactivateBlockWithoutWire($block);

		if($block->getId() === Block::REDSTONE_WIRE){
			$wire = $block;
			$wire->calcSignal(0, RedstoneWire::OFF);
		}
	}

	public function deactivateBlockWithoutWire(Block $block) : void{
		if(!$this->checkPower($block)){
			if(($block instanceof Door) or ($block instanceof Trapdoor) or ($block instanceof FenceGate)){
				if($block->isOpened()){
					$block->onActivate(new Item(0));
				}
			}

	    	if($block->getId() === Block::PISTON or $block->getId() === Block::STICKY_PISTON){
		    	$block->deactivate();
	    	}

			if($block->getId() === Block::LIT_REDSTONE_LAMP){
                $block->turnOff();
            }
		}

		if($block->getId() === Block::POWERED_REPEATER){
			if($this->equals($block->getSide($block->getDirection()))){
				$block->deactivate();
			}
		}
	}

	public function activate(array $ignore = []){
		if($this->canCalc()){
			$this->activated = true;

			$sides = [
				Vector3::SIDE_EAST,
				Vector3::SIDE_WEST,
				Vector3::SIDE_SOUTH,
				Vector3::SIDE_NORTH,
				Vector3::SIDE_DOWN
			];

			foreach($sides as $side){
				if(!in_array($side, $ignore)){
					$block = $this->getSide($side);
					$this->activateBlock($block);
				}
			}
		}
	}

	public function deactivate(array $ignore = []){
		if($this->canCalc()){
			$this->activated = false;

			$sides = [
				Vector3::SIDE_EAST,
				Vector3::SIDE_WEST,
				Vector3::SIDE_SOUTH,
				Vector3::SIDE_NORTH
			];

			foreach($sides as $side){
				if(!in_array($side, $ignore)){
					$block = $this->getSide($side);
					$this->deactivateBlock($block);
				}
			}

			if(!in_array(Vector3::SIDE_DOWN, $ignore)){
				$block = $this->getSide(Vector3::SIDE_DOWN);
				if(!$this->checkPower($block)){
					if($block->getId() === Block::LIT_REDSTONE_LAMP){
						$block->turnOff();
					}
				}

				$block = $this->getSide(Vector3::SIDE_DOWN, 2);
				$this->deactivateBlock($block);
			}
		}
	}

	public function checkPower(Block $block, array $ignore = [], $ignoreWire = false) : bool{
		if($block instanceof PoweredRepeater){
			$backSide = $block->getDirection();
			$back = $block->getSide($backSide);
			if($back instanceof RedstoneSource){
				return $back->isActivated($block);
			}
			if(!$back->isTransparent()){
				$checkSides = [
					Vector3::SIDE_EAST,
					Vector3::SIDE_WEST,
					Vector3::SIDE_SOUTH,
					Vector3::SIDE_NORTH,
					Vector3::SIDE_UP,
					Vector3::SIDE_DOWN,
				];
				$exclude = static::getOppositeSide($backSide);
				foreach($checkSides as $s){
					if($s === $exclude){
						continue;
					}
					$src = $back->getSide($s);
					if($src instanceof RedstoneSource){
						if($src instanceof PoweredRepeater){
							if($back->equals($src->getSide($src->getOppositeDirection())) && $src->isActivated($back)){
								return true;
							}
						}elseif($src->getId() === self::REDSTONE_WIRE){
							$cb0 = $src->getUnconnectedSide()[0];
							if($src->isActivated($back) && ($s === Vector3::SIDE_UP || ($cb0 !== false && $back->equals($src->getSide((int) $cb0))))){
								return true;
							}
						}elseif($src->isActivated($back)){
							return true;
						}
					}
				}
			}

			return false;
		}

		$sides = [
			Vector3::SIDE_EAST,
			Vector3::SIDE_WEST,
			Vector3::SIDE_SOUTH,
			Vector3::SIDE_NORTH
		];

		foreach($sides as $side){
			if(!in_array($side, $ignore)){
				$pos = $block->getSide($side);
				if($pos instanceof RedstoneSource){
					if($pos->isActivated($block)){
						if(($ignoreWire and $pos->getId() !== self::REDSTONE_WIRE) or (!$ignoreWire and $pos->getId() !== self::REDSTONE_WIRE)){
							return true;
						}

						if(!$ignoreWire and $pos->getId() === self::REDSTONE_WIRE){
							$cb = $pos->getUnconnectedSide();
							if($cb[0] !== false && $block->equals($pos->getSide($cb[0]))){
								return true;
							}
							$dirFromWire = Vector3::getOppositeSide($side);
							if($side === Vector3::SIDE_DOWN || !in_array($dirFromWire, $cb[1])){
								return true;
							}
						}
					}
				}
			}
		}

		if($block->getId() === Block::LIT_REDSTONE_LAMP and !in_array(Vector3::SIDE_UP, $ignore)){
			$pos = $block->getSide(Vector3::SIDE_UP);
			if($pos instanceof RedstoneSource and $pos->getId() !== self::REDSTONE_TORCH){
				if($pos->isActivated($block)){
					return true;
				}
			}
		}

		return false;
	}

	public function checkTorchOn(Block $pos, array $ignore = []) : void{
		$sides = [
			Vector3::SIDE_EAST,
			Vector3::SIDE_WEST,
			Vector3::SIDE_SOUTH,
			Vector3::SIDE_NORTH,
			Vector3::SIDE_UP
		];

		foreach($sides as $side){
			if(!in_array($side, $ignore)){
				$block = $pos->getSide($side);
				if($block->getId() === self::REDSTONE_TORCH){
					$faces = [
						1 => 4,
						2 => 5,
						3 => 2,
						4 => 3,
						5 => 0,
						6 => 0,
						0 => 0,
					];

					if($block->getSide($faces[$block->meta])->equals($pos)){
						$ignoreBlock = $this->getSide(static::getOppositeSide($faces[$block->meta]));
						$block->turnOff((string) Level::chunkBlockHash($ignoreBlock->x, $ignoreBlock->y, $ignoreBlock->z));
					}
				}
			}
		}
	}

	public function checkTorchOff(Block $pos, array $ignore = []) : void{
		$sides = [
			Vector3::SIDE_EAST,
			Vector3::SIDE_WEST,
			Vector3::SIDE_SOUTH,
			Vector3::SIDE_NORTH,
			Vector3::SIDE_UP
		];

		foreach($sides as $side){
			if(!in_array($side, $ignore)){
				$block = $pos->getSide($side);
				if($block->getId() === self::UNLIT_REDSTONE_TORCH){
					$faces = [
						1 => 4,
						2 => 5,
						3 => 2,
						4 => 3,
						5 => 0,
						6 => 0,
						0 => 0,
					];

					if($block->getSide($faces[$block->meta])->equals($pos)){
						$ignoreBlock = $this->getSide(static::getOppositeSide($faces[$block->meta]));
						$block->turnOn((string) Level::chunkBlockHash($ignoreBlock->x, $ignoreBlock->y, $ignoreBlock->z));
					}
				}
			}
		}
	}

	public function getStrength() : int{
		if($this->isActivated()){
			return $this->maxStrength;
		}

		return 0;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
