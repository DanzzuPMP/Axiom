<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\item\Item;
use pocketmine\item\ItemFactory;
use pocketmine\network\mcpe\NetworkSession;
use pocketmine\network\mcpe\protocol\types\inventory\FullContainerName;
use pocketmine\network\mcpe\protocol\types\ContainerIds;

class InventorySlotPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::INVENTORY_SLOT_PACKET;

	public $windowId;
	public $inventorySlot;
	public $isNullItem;
	public $containerName;
	public $dynamicContainerSize = 0;
	public $storage;
    public $dynamicContainerId = 0;
	public $item;

	protected function decodePayload(){
		$this->windowId = $this->getUnsignedVarInt();
		$this->inventorySlot = $this->getUnsignedVarInt();
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_392 && $this->getProtocol() <= ProtocolInfo::PROTOCOL_428){
		    $this->isNullItem = $this->getVarInt();
		}
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_2225){
			if($this->getBool()){
				$this->containerName = FullContainerName::read($this);
			}
			if($this->getBool()){
				$this->storage = $this->getSlot();
			}
			$this->item = $this->getSlot();
			return;
		}
        if($this->getProtocol() >= ProtocolInfo::PROTOCOL_712){
			if($this->getProtocol() >= ProtocolInfo::PROTOCOL_729){
				$this->containerName = FullContainerName::read($this);
				if($this->getProtocol() >= ProtocolInfo::PROTOCOL_748){
					$this->storage = $this->getSlot();
				}else{
				    $this->dynamicContainerSize = $this->getUnsignedVarInt();
				}
			}else{
                $this->dynamicContainerId = $this->getUnsignedVarInt();
			}
        }
		$this->item = $this->getSlot();
	}

	protected function encodePayload(){
		$this->putUnsignedVarInt($this->windowId);
		$this->putUnsignedVarInt($this->inventorySlot);
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_392 && $this->getProtocol() <= ProtocolInfo::PROTOCOL_428){
	    	$this->putVarInt($this->item->isNull() ? 0 : 1);
		}
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_2225){
			if($this->containerName !== null){
				$this->putBool(true);
				$this->containerName->write($this);
			}else{
				$this->putBool(false);
			}
			if($this->storage !== null){
				$this->putBool(true);
				$this->putSlot($this->storage);
			}else{
				$this->putBool(false);
			}
			$this->putSlot($this->item);
			return;
		}
        if($this->getProtocol() >= ProtocolInfo::PROTOCOL_712){
			if($this->getProtocol() >= ProtocolInfo::PROTOCOL_729){
				($this->containerName ?? new FullContainerName(ContainerIds::FIRST))->write($this);
				if($this->getProtocol() >= ProtocolInfo::PROTOCOL_748){
					$this->putSlot($this->storage ?? ItemFactory::get(Item::AIR));
				}else{
				    $this->putUnsignedVarInt($this->dynamicContainerSize);
				}
			}else{
                $this->putUnsignedVarInt($this->dynamicContainerId);
			}
        }
		$this->putSlot($this->item);
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleInventorySlot($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
