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
use function count;

class InventoryContentPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::INVENTORY_CONTENT_PACKET;

	public $windowId;
	public $items = [];
    public $index = [];
	public $containerName;
	public $dynamicContainerSize = 0;
	public $storage = null;
    public $dynamicContainerId = 0;

	protected function decodePayload(){
		$this->windowId = $this->getUnsignedVarInt();
		$count = $this->getUnsignedVarInt();
		for($i = 0; $i < $count; ++$i){
			if($this->getProtocol() >= ProtocolInfo::PROTOCOL_392 && $this->getProtocol() <= ProtocolInfo::PROTOCOL_428){
				$this->index[] = $this->getVarInt();
			}
			$this->items[] = $this->getSlot();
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
	}

	protected function encodePayload(){
		$this->putUnsignedVarInt($this->windowId);
		$this->putUnsignedVarInt(count($this->items));
		$index = 1;
		foreach($this->items as $item){
			if($this->getProtocol() >= ProtocolInfo::PROTOCOL_392 && $this->getProtocol() <= ProtocolInfo::PROTOCOL_428){
				if($item->getId() === 0){
					$this->putVarInt(0);
				}else{
			     	$this->putVarInt($index++);
				}
			}
			$this->putSlot($item);
		}

        if($this->getProtocol() >= ProtocolInfo::PROTOCOL_712){
			if($this->getProtocol() >= ProtocolInfo::PROTOCOL_729){
				($this->containerName ?? new FullContainerName($this->getProtocol() >= ProtocolInfo::PROTOCOL_2225 ? 0 : ContainerIds::FIRST))->write($this);
				if($this->getProtocol() >= ProtocolInfo::PROTOCOL_748){
					$this->putSlot($this->storage ?? ItemFactory::get(Item::AIR));
				}else{
				    $this->putUnsignedVarInt($this->dynamicContainerSize);
				}
			}else{
                $this->putUnsignedVarInt($this->dynamicContainerId);
			}
        }
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleInventoryContent($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
