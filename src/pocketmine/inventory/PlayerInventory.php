<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\inventory;

use InvalidArgumentException;
use LogicException;
use pocketmine\entity\Human;
use pocketmine\item\Item;
use pocketmine\item\ItemFactory;
use pocketmine\event\player\PlayerItemHeldEvent;
use pocketmine\network\mcpe\cache\CreativePacketCache;
use pocketmine\network\mcpe\protocol\CreativeContentPacket;
use pocketmine\network\mcpe\protocol\ContainerSetContentPacket;
use pocketmine\network\mcpe\protocol\InventoryContentPacket;
use pocketmine\network\mcpe\protocol\MobEquipmentPacket;
use pocketmine\network\mcpe\protocol\ProtocolInfo;
use pocketmine\network\mcpe\protocol\types\ContainerIds;
use pocketmine\network\mcpe\protocol\types\CreativeGroup;
use pocketmine\Player;
use RuntimeException;
use SplFixedArray;
use function array_search;
use function in_array;
use function is_array;
use function range;

class PlayerInventory extends BaseInventory{

	protected $holder;
	protected $itemInHandIndex = 0;
	protected $hotbar;

	public function __construct(Human $player){
		$this->holder = $player;
		$this->resetHotbar();
		parent::__construct();
	}

	public function getName() : string{
		return "Player";
	}

	public function getDefaultSize() : int{
		return 36;
	}

	public function getHotbarSlotIndex(int $index) : int{
		return $this->hotbar[$index] ?? -1;
	}

	public function setHotbarSlotIndex(int $hotbarSlot, int $inventorySlot){
		if($inventorySlot < -1 or $inventorySlot >= $this->getSize()){
			throw new InvalidArgumentException("Inventory slot index \"$inventorySlot\" is out of range");
		}

		if($inventorySlot !== -1 and ($alreadyEquippedIndex = array_search($inventorySlot, $this->getHotbar(), true)) !== false){
			/* Swap the slots
			 * This assumes that the equipped slot can only be equipped in one other slot
			 * it will not account for ancient bugs where the same slot ended up linked to several hotbar slots.
			 * Such bugs will require a hotbar reset to default.
			 */
			$this->hotbar[$alreadyEquippedIndex] = $this->hotbar[$hotbarSlot];
		}

		$this->hotbar[$hotbarSlot] = $inventorySlot;
	}

	public function getHotbarSlotItem(int $hotbarSlotIndex) : Item{
		$inventorySlot = $this->getHotbarSlotIndex($hotbarSlotIndex);
		if($inventorySlot !== -1){
			return $this->getItem($inventorySlot);
		}else{
			return ItemFactory::get(Item::AIR, 0, 0);
		}
	}

	public function getHotbar() : array{
		return $this->hotbar->toArray();
	}

	public function resetHotbar() : void{
		$this->hotbar = SplFixedArray::fromArray(range(0, $this->getHotbarSize() - 1, 1));
	}

    public function isHotbarSlot(int $hotbarSlot) : bool{
        return $hotbarSlot >= 0 && $hotbarSlot <= $this->getHotbarSize();
    }

	public function throwIfNotHotbarSlot(int $slot){
		if(!$this->isHotbarSlot($slot)){
			throw new InvalidArgumentException("$slot is not a valid hotbar slot index (expected 0 - " . ($this->getHotbarSize() - 1) . ")");
		}
	}

	public function getHeldItemIndex() : int{
		return $this->itemInHandIndex;
	}

	public function equipItem(int $hotbarSlot, ?int $inventorySlot = null) : bool{
		$holder = $this->getHolder();
		if(!$this->isHotbarSlot($hotbarSlot)){
			if($holder instanceof Player){
				$this->sendContents($holder);
			}
			return false;
		}

		if($holder instanceof Player){
			$ev = new PlayerItemHeldEvent($holder, $inventorySlot === null ? $this->getItem($hotbarSlot) : $this->getItem($inventorySlot), $hotbarSlot);
			$ev->call();

			if($ev->isCancelled()){
				$this->sendHeldItem($holder);
				return false;
			}
		}
		$this->setHeldItemIndex($hotbarSlot, false, $inventorySlot);

		return true;
	}

	public function setHeldItemIndex(int $hotbarSlot, bool $send = true, ?int $inventorySlot = null){
	    $this->throwIfNotHotbarSlot($hotbarSlot);
		$this->itemInHandIndex = $hotbarSlot;

		if($inventorySlot !== null){
			/* Handle a hotbar slot mapping change. This allows PE to select different inventory slots.
			 * This is the only time slot mapping should ever be changed. */
            $this->setHotbarSlotIndex($hotbarSlot, $inventorySlot);
		}

		if($this->getHolder() instanceof Player and $send){
			$this->sendHeldItem($this->getHolder());
		}

		$this->sendHeldItem($this->getHolder()->getViewers());
	}

	public function getItemInHand() : Item{
		return $this->getHotbarSlotItem($this->itemInHandIndex);
	}

	public function setItemInHand(Item $item) : bool{
		return $this->setItem($this->getHeldItemSlot(), $item);
	}

	public function getHeldItemSlot() : int{
		return $this->getHotbarSlotIndex($this->itemInHandIndex);
	}

	public function setHeldItemSlot(int $slot){
		if($slot >= -1 and $slot < $this->getSize()){
			$this->setHotbarSlotIndex($this->getHeldItemIndex(), $slot);
		}
	}

	public function sendHeldItem($target){
		$item = $this->getItemInHand();

		$pk = new MobEquipmentPacket();
		$pk->entityRuntimeId = $this->getHolder()->getId();
		$pk->item = $item;
		$pk->inventorySlot = $this->getHeldItemSlot();
		$pk->hotbarSlot = $this->getHeldItemIndex();
		$pk->windowId = ContainerIds::INVENTORY;

		if(!is_array($target)){
		    if($target->getProtocol() >= ProtocolInfo::PROTOCOL_130){
		        $pk->inventorySlot = $pk->hotbarSlot;
		    }
			$target->dataPacket($pk);
			if($this->getHeldItemSlot() !== -1 and $target === $this->getHolder()){
				$this->sendSlot($this->getHeldItemSlot(), $target);
			}
		}else{
		    foreach($target as $player){
		        $packet = clone $pk;
		        if($player->getProtocol() >= ProtocolInfo::PROTOCOL_130){
		            $packet->inventorySlot = $pk->hotbarSlot;
		        }
		        $player->dataPacket($packet);
		    }
			if($this->getHeldItemSlot() !== -1 and in_array($this->getHolder(), $target, true)){
				$this->sendSlot($this->getHeldItemSlot(), $this->getHolder());
			}
		}
	}

	public function sendArmorContents($target){
		$holder = $this->getHolder();
		if($holder instanceof Human){
			$holder->getArmorInventory()->sendContents($target);
		}
	}

	public function getArmorContents() : array{
		$holder = $this->getHolder();
		return $holder instanceof Human ? $holder->getArmorInventory()->getContents(true) : [];
	}

	public function setArmorContents(array $items) : void{
		$holder = $this->getHolder();
		if($holder instanceof Human){
			$holder->getArmorInventory()->setContents($items);
		}
	}

	public function getHelmet() : Item{
		$holder = $this->getHolder();
		return $holder instanceof Human ? $holder->getArmorInventory()->getHelmet() : ItemFactory::get(0);
	}

	public function setHelmet(Item $helmet) : bool{
		$holder = $this->getHolder();
		return $holder instanceof Human ? $holder->getArmorInventory()->setHelmet($helmet) : false;
	}

	public function getChestplate() : Item{
		$holder = $this->getHolder();
		return $holder instanceof Human ? $holder->getArmorInventory()->getChestplate() : ItemFactory::get(0);
	}

	public function setChestplate(Item $chestplate) : bool{
		$holder = $this->getHolder();
		return $holder instanceof Human ? $holder->getArmorInventory()->setChestplate($chestplate) : false;
	}

	public function getLeggings() : Item{
		$holder = $this->getHolder();
		return $holder instanceof Human ? $holder->getArmorInventory()->getLeggings() : ItemFactory::get(0);
	}

	public function setLeggings(Item $leggings) : bool{
		$holder = $this->getHolder();
		return $holder instanceof Human ? $holder->getArmorInventory()->setLeggings($leggings) : false;
	}

	public function getBoots() : Item{
		$holder = $this->getHolder();
		return $holder instanceof Human ? $holder->getArmorInventory()->getBoots() : ItemFactory::get(0);
	}

	public function setBoots(Item $boots) : bool{
		$holder = $this->getHolder();
		return $holder instanceof Human ? $holder->getArmorInventory()->setBoots($boots) : false;
	}

	public function getHotbarSize() : int{
		return 9;
	}

	public function sendCreativeContents(){
		
		$holder = $this->getHolder();
		if(!($holder instanceof Player)){
			throw new LogicException("Cannot send creative inventory contents to non-player inventory holder");
		}

		if($holder->getProtocol() >= ProtocolInfo::PROTOCOL_392){
		    $pk = new CreativeContentPacket();
			$pk->items = !$holder->isSpectator() ? CreativePacketCache::getInstance()->getItems($holder->getProtocol()) : [];
		    $pk->groups = CreativePacketCache::getInstance()->getGroups($holder->getProtocol());
        }elseif($holder->getProtocol() >= ProtocolInfo::PROTOCOL_130){
            $creativeItemEntries = !$holder->isSpectator() ? CreativePacketCache::getInstance()->getItems($holder->getProtocol()) : [];

            $items = [];
            foreach($creativeItemEntries as $creativeItemEntry){
                $items[] = clone $creativeItemEntry->getItem();
            }

	    	$pk = new InventoryContentPacket();
	    	$pk->windowId = ContainerIds::CREATIVE;
			$pk->items = $items;
        }else{
	   	    $pk = new ContainerSetContentPacket();
	    	$pk->windowid = ContainerIds::CREATIVE;
		    if($holder->getGamemode() === Player::CREATIVE){
                $creativeItemEntries = CreativePacketCache::getInstance()->getItems($holder->getProtocol());
                foreach($creativeItemEntries as $i => $creativeItemEntry){
                    $pk->slots[$i] = clone $creativeItemEntry->getItem();
                }
		    }
		    $pk->targetEid = $holder->getId();
        }

        $holder->dataPacket($pk);
    }

    public function clearAll(bool $send = true) : void{
        $this->resetHotbar();
        parent::clearAll($send);
    }

	public function onSlotChange(int $index, Item $before, bool $send) : void{
	    parent::onSlotChange($index, $before, $send);
		if($index === $this->itemInHandIndex){
			$this->sendHeldItem($this->holder->getViewers());
			if($send && $this->holder instanceof Player){
				$this->sendHeldItem($this->holder);
			}
		}
	}

	public function getHolder(){
		return $this->holder;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
