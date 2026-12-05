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
use function chr;
use function ord;

class ContainerSetSlotPacket extends DataPacket{
	const NETWORK_ID = ProtocolInfo::CONTAINER_SET_SLOT_PACKET;

	public $windowid;
	public $slot;
	public $hotbarSlot = 0;
	public $item;
	public $selectSlot = 0;

	public function decodePayload(){
		$this->windowid = $this->getByte();
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
	    	$this->slot = $this->getVarInt();
	    	$this->hotbarSlot = $this->getVarInt();
		}else{
		    $this->slot = $this->getShort();
		    $this->hotbarSlot = $this->getShort();
		}
		if($this->getProtocol() <= ProtocolInfo::PROTOCOL_70 && $this->feof()){
			$this->item = ItemFactory::get(Item::AIR);
			return;
		}
		$this->item = $this->getSlot();
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_92){
		    $this->selectSlot = $this->getByte();
		}
	}

	public function encodePayload(){
        $this->putByte($this->windowid);
        if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
	    	$this->putVarInt($this->slot);
	    	$this->putVarInt($this->hotbarSlot);
        }else{
            $this->putShort($this->slot);
            $this->putShort($this->hotbarSlot);
        }
		$this->putSlot($this->item);
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_92){
            $this->putByte($this->selectSlot);
		}
	}

	public function mustBeDecoded() : bool{
		return true;
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleContainerSetSlot($this);
	}

}

/* Based on PocketMine-MP (LGPL-3.0) */
