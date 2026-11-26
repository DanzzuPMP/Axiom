<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\inventory;

use pocketmine\item\Item;
use pocketmine\network\mcpe\protocol\ContainerSetDataPacket;
use pocketmine\network\mcpe\protocol\types\WindowTypes;
use pocketmine\Player;
use pocketmine\tile\Furnace;

class FurnaceInventory extends ContainerInventory{
	protected $holder;

	public function __construct(Furnace $tile){
		parent::__construct($tile);
	}

	public function onOpen(Player $who) : void{
		parent::onOpen($who);

		$windowId = $who->getWindowId($this);
		if($windowId > 0 && $this->holder instanceof Furnace){
			$pk = new ContainerSetDataPacket();
			$pk->windowId = $windowId;
			$pk->property = ContainerSetDataPacket::PROPERTY_FURNACE_TICK_COUNT;
			$pk->value = $this->holder->getCookTime();
			$who->dataPacket($pk);

			$pk = new ContainerSetDataPacket();
			$pk->windowId = $windowId;
			$pk->property = ContainerSetDataPacket::PROPERTY_FURNACE_LIT_TIME;
			$pk->value = $this->holder->getFuelTicksLeft();
			$who->dataPacket($pk);

			$pk = new ContainerSetDataPacket();
			$pk->windowId = $windowId;
			$pk->property = ContainerSetDataPacket::PROPERTY_FURNACE_LIT_DURATION;
			$pk->value = $this->holder->getMaxTime();
			$who->dataPacket($pk);
		}
	}

	public function getNetworkType() : int{
		return WindowTypes::FURNACE;
	}

	public function getName() : string{
		return "Furnace";
	}

	public function getDefaultSize() : int{
		return 3; 
	}

	public function getHolder(){
		return $this->holder;
	}

	public function getResult() : Item{
		return $this->getItem(2);
	}

	public function getFuel() : Item{
		return $this->getItem(1);
	}

	public function getSmelting() : Item{
		return $this->getItem(0);
	}

	public function setResult(Item $item) : bool{
		return $this->setItem(2, $item);
	}

	public function setFuel(Item $item) : bool{
		return $this->setItem(1, $item);
	}

	public function setSmelting(Item $item) : bool{
		return $this->setItem(0, $item);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
