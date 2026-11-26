<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\inventory;

use pocketmine\entity\Living;
use pocketmine\inventory\utils\EquipmentSlot;
use pocketmine\item\Item;
use pocketmine\network\mcpe\protocol\MobEquipmentPacket;
use pocketmine\Player;

class EntityEquipment extends BaseInventory{

	protected $holder;

	public function __construct(Living $entity){
		$this->holder = $entity;
		parent::__construct();
	}

	public function getName() : string{
		return "Entity Equipment";
	}

	public function getDefaultSize() : int{
		return 2; // equipment slots (1 mainhand, 1 offhand)
	}

	public function getHolder() : Living{
		return $this->holder;
	}

	public function sendSlot(int $index, $target) : void{
		if($target instanceof Player){
			$target = [$target];
		}

		$pk = new MobEquipmentPacket();
		$pk->entityRuntimeId = $this->holder->getId();
		$pk->inventorySlot = $pk->hotbarSlot = $index;
		$pk->item = $this->getItem($index);

		if($target instanceof Player){
			$target = [$target];
		}

		foreach($target as $player){
			$player->sendDataPacket($pk);
		}
	}

	public function getViewers() : array{
		return $this->holder->getViewers();
	}

	public function getItemInHand() : Item{
		return $this->getItem(EquipmentSlot::MAINHAND);
	}

	public function getOffhandItem() : Item{
		return $this->getItem(EquipmentSlot::OFFHAND);
	}

	public function setItemInHand(Item $item, bool $send = true) : bool{
		return $this->setItem(EquipmentSlot::MAINHAND, $item, $send);
	}

	public function setOffhandItem(Item $item, bool $send = true) : bool{
		return $this->setItem(EquipmentSlot::OFFHAND, $item, $send);
	}

	public function sendContents($target) : void{
		$this->sendSlot(EquipmentSlot::MAINHAND, $target);
		$this->sendSlot(EquipmentSlot::OFFHAND, $target);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
