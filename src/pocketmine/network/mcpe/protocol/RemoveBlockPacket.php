<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;

class RemoveBlockPacket extends DataPacket{
	const NETWORK_ID = ProtocolInfo::REMOVE_BLOCK_PACKET;

	public $entityRuntimeId;
	public $x;
	public $y;
	public $z;

	public function decodePayload(){
	    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
	    	$this->getBlockPosition($this->x, $this->y, $this->z);
	    }else{
	        $this->entityRuntimeId = $this->getEntityRuntimeId();
	        $this->x = $this->getInt();
	        $this->z = $this->getInt();
	        $this->y = $this->getByte();
	    }
	}

	public function encodePayload(){
	    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
	    	$this->putBlockPosition($this->x, $this->y, $this->z);
	    }else{
	        $this->putEntityRuntimeId($this->entityRuntimeId);
	        $this->putInt($this->x);
	        $this->putInt($this->z);
	        $this->putByte($this->y);
	    }
	}

	public function mustBeDecoded() : bool{
		return true;
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleRemoveBlock($this);
	}

}

/* Based on PocketMine-MP (LGPL-3.0) */
