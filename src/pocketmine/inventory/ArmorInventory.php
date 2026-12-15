<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\inventory;

use pocketmine\entity\Living;
use pocketmine\item\Armor;
use pocketmine\item\Item;
use pocketmine\item\ItemFactory;
use pocketmine\network\mcpe\protocol\ContainerSetContentPacket;
use pocketmine\network\mcpe\protocol\ContainerSetSlotPacket;
use pocketmine\network\mcpe\protocol\InventoryContentPacket;
use pocketmine\network\mcpe\protocol\InventorySlotPacket;
use pocketmine\network\mcpe\protocol\MobArmorEquipmentPacket;
use pocketmine\network\mcpe\protocol\ProtocolInfo;
use pocketmine\network\mcpe\protocol\types\inventory\FullContainerName;
use pocketmine\Player;
use function array_merge;

class ArmorInventory extends BaseInventory{
	public const SLOT_HEAD = 0;
	public const SLOT_CHEST = 1;
	public const SLOT_LEGS = 2;
	public const SLOT_FEET = 3;

	protected $holder;

	public function __construct(Living $holder){
		$this->holder = $holder;
		parent::__construct();
	}

	public function getHolder() : Living{
		return $this->holder;
	}

	public function getName() : string{
		return "Armor";
	}

	public function getDefaultSize() : int{
		return 4;
	}

	public function getHelmet() : Item{
		return $this->getItem(self::SLOT_HEAD);
	}

	public function getChestplate() : Item{
		return $this->getItem(self::SLOT_CHEST);
	}

	public function getLeggings() : Item{
		return $this->getItem(self::SLOT_LEGS);
	}

	public function getBoots() : Item{
		return $this->getItem(self::SLOT_FEET);
	}

	public function setHelmet(Item $helmet) : bool{
		return $this->setItem(self::SLOT_HEAD, $helmet);
	}

	public function setChestplate(Item $chestplate) : bool{
		return $this->setItem(self::SLOT_CHEST, $chestplate);
	}

	public function setLeggings(Item $leggings) : bool{
		return $this->setItem(self::SLOT_LEGS, $leggings);
	}

	public function setBoots(Item $boots) : bool{
		return $this->setItem(self::SLOT_FEET, $boots);
	}

    public function setItem(int $index, Item $item, bool $send = true) : bool{
        if($item instanceof Armor){
            if($item->getArmorSlot() === $index){
                return parent::setItem($index, $item, $send);
            }
        }

        return false;
    }

	public function sendSlot(int $index, $target) : void{
		if($target instanceof Player){
			$target = [$target];
		}

		$pk = new MobArmorEquipmentPacket();
		$pk->entityRuntimeId = $this->getHolder()->getId();
		$pk->head = $this->getHelmet();
		$pk->chest = $this->getChestplate();
		$pk->legs = $this->getLeggings();
		$pk->feet = $this->getBoots();
        $pk->body = ItemFactory::get(Item::AIR);

		foreach($target as $player){
			if($player === $this->getHolder()){

                if($player->getProtocol() >= ProtocolInfo::PROTOCOL_130){
		    		$pk2 = new InventorySlotPacket();
			    	$pk2->windowId = $player->getWindowId($this);
			    	$pk2->inventorySlot = $index;
					if($player->getProtocol() >= ProtocolInfo::PROTOCOL_729){
						$pk2->containerName = new FullContainerName($this->getContainerUIId());
					}
			    	$pk2->item = $this->getItem($index);
			    	$player->dataPacket(clone $pk2);
                }else{
        	    	$pk2 = new ContainerSetSlotPacket();
	            	$pk2->slot = $index;
	            	$pk2->item = $this->getItem($index);
	            	$pk2->windowid = $player->getWindowId($this);
                    $player->dataPacket(clone $pk2);
                }
			}else{
				$player->dataPacket(clone $pk);
			}
		}
	}

	public function sendContents($target) : void{
		if($target instanceof Player){
			$target = [$target];
		}

		$pk = new MobArmorEquipmentPacket();
		$pk->entityRuntimeId = $this->getHolder()->getId();
		$pk->head = $this->getHelmet();
		$pk->chest = $this->getChestplate();
		$pk->legs = $this->getLeggings();
		$pk->feet = $this->getBoots();
        $pk->body = ItemFactory::get(Item::AIR);

		foreach($target as $player){
			if($player === $this->getHolder()){
			    if($player->getProtocol() >= ProtocolInfo::PROTOCOL_130){
		    		$pk2 = new InventoryContentPacket();
			    	$pk2->windowId = $player->getWindowId($this);
					if($player->getProtocol() >= ProtocolInfo::PROTOCOL_729){
						$pk2->containerName = new FullContainerName($this->getContainerUIId());
					}
			    	$pk2->items = $this->getContents(true);
			    	$player->dataPacket(clone $pk2);
			    }else{
			        $pk2 = new ContainerSetContentPacket();
		        	$pk2->windowid = $player->getWindowId($this);
		        	$pk2->targetEid = $player->getId();
		        	$pk2->slots = $this->getContents(true);
			        $player->dataPacket(clone $pk2);
			    }
			}else{
				$player->dataPacket(clone $pk);
			}
		}
	}

	public function onSlotChange(int $index, Item $before, bool $send) : void{
		$this->sendSlot($index, $this->getViewers());
	}

	public function getViewers() : array{
		return array_merge(parent::getViewers(), $this->holder->getViewers());
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
