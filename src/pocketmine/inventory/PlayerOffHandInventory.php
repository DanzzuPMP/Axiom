<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\inventory;

use BadMethodCallException;
use pocketmine\Player;
use pocketmine\entity\Human;
use pocketmine\item\Item;
use pocketmine\network\mcpe\protocol\MobEquipmentPacket;
use pocketmine\network\mcpe\protocol\ProtocolInfo;
use pocketmine\network\mcpe\protocol\types\ContainerIds;

class PlayerOffHandInventory extends BaseInventory{
	protected $holder;

	public function __construct(Human $holder){
		$this->holder = $holder;
		parent::__construct();
	}

	public function getHolder() : Human{
		return $this->holder;
	}

	public function setItemInHand(Item $item) : void{
		$this->setItem(0, $item);
	}

	public function onSlotChange(int $index, Item $before, bool $send) : void{
	    if($send === true){
	    	foreach($this->viewers as $viewer){
		    	$this->sendContents($viewer); // Sync contents of this inventory instead of slot... #blamemojang?
	    	}
		}

	    foreach($this->holder->getViewers() as $viewer){
		    $this->sendOffhand($viewer);
	    }
	}

    public function sendOffhand(Player $target) : void{
		if($target->getProtocol() < ProtocolInfo::PROTOCOL_110 || $target->isJavaClient()){
			return;
		}
		$pk = new MobEquipmentPacket();
		$pk->entityRuntimeId = $this->holder->getId();
		$pk->item = $this->getItemInHand();
		$pk->inventorySlot = $this->getHeldItemIndex();
		$pk->hotbarSlot = $this->getHeldItemIndex();
		$pk->windowId = ContainerIds::OFFHAND;

		$target->sendDataPacket(clone $pk);
    }

	public function getItemInHand() : Item{
		return $this->getItem(0);
	}

	public function getHeldItemIndex() : int{
		return 0;
	}

	public function getName() : string{
		return "Offhand";
	}

	public function getDefaultSize() : int{
		return 1;
	}

	public function setSize(int $size) : void{
		throw new BadMethodCallException("OffHand can only carry one item at a time");
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
