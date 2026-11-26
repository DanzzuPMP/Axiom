<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;
use pocketmine\network\mcpe\protocol\types\ContainerIds;
use function chr;
use function ord;

class ContainerSetContentPacket extends DataPacket{
	const NETWORK_ID = ProtocolInfo::CONTAINER_SET_CONTENT_PACKET;

	public $windowid;
	public $targetEid;
	public $slots = [];
	public $hotbar = [];

	public function decodePayload(){
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_110){
	    	$this->windowid = $this->getUnsignedVarInt();
	    	$this->targetEid = $this->getEntityUniqueId();
		}else{
			$this->windowid = $this->getByte();
		}
		$count = $this->getProtocol() >= ProtocolInfo::PROTOCOL_90 ? $this->getUnsignedVarInt() : $this->getShort();
		for($s = 0; $s < $count and !$this->feof(); ++$s){
			$this->slots[$s] = $this->getSlot();
		}

		$hotbarCount = $this->getProtocol() >= ProtocolInfo::PROTOCOL_90 ? $this->getUnsignedVarInt() : $this->getShort(); 
		for($s = 0; $s < $hotbarCount and !$this->feof(); ++$s){
			$this->hotbar[$s] = $this->getProtocol() >= ProtocolInfo::PROTOCOL_90 ? $this->getVarInt() : $this->getInt();
		}
	}

	public function encodePayload(){
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_110){
	    	$this->putUnsignedVarInt($this->windowid);
	    	$this->putEntityUniqueId($this->targetEid);
		}else{
            $this->putByte($this->windowid);
		}
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
	    	$this->putUnsignedVarInt(count($this->slots));
		}else{
		    $this->putShort(count($this->slots));
		}
		foreach($this->slots as $slot){
			$this->putSlot($slot);
		}
		if($this->windowid === ContainerIds::INVENTORY and count($this->hotbar) > 0){
		    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
		    	$this->putUnsignedVarInt(count($this->hotbar));
		    }else{
		        $this->putShort(count($this->hotbar));
		    }
			foreach($this->hotbar as $slot){
			    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
			    	$this->putVarInt($slot);
			    }else{
			        $this->putInt($slot);
			    }
			}
		}else{
		    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
		    	$this->putUnsignedVarInt(0);
		    }else{
		        $this->putShort(0);
		    }
		}
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleContainerSetContent($this);
	}

}

/* Based on PocketMine-MP (LGPL-3.0) */
