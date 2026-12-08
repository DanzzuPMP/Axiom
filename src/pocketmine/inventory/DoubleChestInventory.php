<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\inventory;

use pocketmine\item\Item;
use pocketmine\network\mcpe\protocol\types\ContainerIds;
use pocketmine\Player;
use pocketmine\tile\Chest;
use function array_merge;
use function array_slice;
use function count;

class DoubleChestInventory extends ChestInventory implements InventoryHolder{
	private $left;
	private $right;

	public function __construct(Chest $left, Chest $right){
		$this->left = $left->getRealInventory();
		$this->right = $right->getRealInventory();
		$items = array_merge($this->left->getContents(true), $this->right->getContents(true));
		BaseInventory::__construct($items);
	}

	public function getName() : string{
		return "Double Chest";
	}

	public function getDefaultSize() : int{
		return $this->left->getDefaultSize() + $this->right->getDefaultSize();
	}

	public function getInventory(){
		return $this;
	}

	public function getHolder(){
		return $this->left !== null ? $this->left->getHolder() : null;
	}

	public function isAccessibleBy(Player $player) : bool{
		if($player->isClosed() || !$player->isAlive() || $player->getWindowId($this) === ContainerIds::NONE){
			return false;
		}
		if(!($this->left instanceof ChestInventory) || !($this->right instanceof ChestInventory)){
			return false;
		}
		$leftHolder = $this->left->getHolder();
		$rightHolder = $this->right->getHolder();
		if(!($leftHolder instanceof Chest) || !($rightHolder instanceof Chest)){
			return false;
		}
		if($leftHolder->isClosed() || $rightHolder->isClosed() || !$leftHolder->isValid() || !$rightHolder->isValid()){
			return false;
		}
		if($leftHolder->getLevel() !== $player->getLevel() || $rightHolder->getLevel() !== $player->getLevel()){
			return false;
		}

		return $player->distanceSquared($leftHolder->add(0.5, 0.5, 0.5)) <= 64
			|| $player->distanceSquared($rightHolder->add(0.5, 0.5, 0.5)) <= 64;
	}

	public function getItem(int $index) : Item{
		return $index < $this->left->getSize() ? $this->left->getItem($index) : $this->right->getItem($index - $this->left->getSize());
	}

	public function setItem(int $index, Item $item, bool $send = true) : bool{
		$old = $this->getItem($index);
		if($index < $this->left->getSize() ? $this->left->setItem($index, $item, $send) : $this->right->setItem($index - $this->left->getSize(), $item, $send)){
			$this->onSlotChange($index, $old, $send);
			return true;
		}
		return false;
	}

	public function getContents(bool $includeEmpty = false) : array{
		$result = $this->left->getContents($includeEmpty);
		$leftSize = $this->left->getSize();

		foreach($this->right->getContents($includeEmpty) as $i => $item){
			$result[$i + $leftSize] = $item;
		}

		return $result;
	}

	public function setContents(array $items, bool $send = true) : void{
		$size = $this->getSize();
		if(count($items) > $size){
			$items = array_slice($items, 0, $size, true);
		}

		$leftSize = $this->left->getSize();

		for($i = 0; $i < $size; ++$i){
			if(!isset($items[$i])){
				if(($i < $leftSize and isset($this->left->slots[$i])) or isset($this->right->slots[$i - $leftSize])){
					$this->clear($i, false);
				}
			}elseif(!$this->setItem($i, $items[$i], false)){
				$this->clear($i, false);
			}
		}

		if($send){
			$this->sendContents($this->getViewers());
		}
	}

	public function onOpen(Player $who) : void{
		parent::onOpen($who);

		if(count($this->getViewers()) === 1 and $this->right->getHolder()->isValid()){
			$this->right->broadcastBlockEventPacket(true);
		}
	}

	public function onClose(Player $who) : void{
		if(count($this->getViewers()) === 1 and $this->right->getHolder()->isValid()){
			$this->right->broadcastBlockEventPacket(false);
		}
		parent::onClose($who);
	}

	public function getLeftSide() : ChestInventory{
		return $this->left;
	}

	public function getRightSide() : ChestInventory{
		return $this->right;
	}

	public function invalidate(){
		$this->left = null;
		$this->right = null;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
