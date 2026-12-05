<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\item\Item;
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\NetworkSession;

class UseItemPacket extends DataPacket{

	const NETWORK_ID = ProtocolInfo::USE_ITEM_PACKET;

	public $x;
	public $y;
	public $z;
	public $blockId;
	public $face;
	public $playerPos;
	public $clickPos;
	public $slot;
	public $item;

	public function decodePayload(){
		$this->getBlockPosition($this->x, $this->y, $this->z);
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_92){
		    $this->blockId = $this->getUnsignedVarInt();
		}
		$this->face = $this->getProtocol() >= ProtocolInfo::PROTOCOL_90 ? $this->getVarInt() : $this->getByte();
		$this->clickPos = $this->getVector3();
		$this->playerPos = $this->getVector3();
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_81){
			$this->slot = $this->getProtocol() >= ProtocolInfo::PROTOCOL_90 ? $this->getVarInt() : $this->getInt();
		}else{
			$this->slot = 0;
		}
		$this->item = $this->getSlot();
	}

	public function encodePayload(){
	    $this->putBlockPosition($this->x, $this->y, $this->z);
	    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_92){
	    	$this->putUnsignedVarInt($this->blockId);
	    }
	    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
	    	$this->putVarInt($this->face);
	    }else{
	        $this->putByte($this->face);
	    }
		$this->putVector3($this->clickPos);
		$this->putVector3($this->playerPos);
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_81){
			if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
		    	$this->putVarInt($this->slot);
			}else{
			    $this->putInt($this->slot);
			}
		}
		$this->putSlot($this->item);
	}

	public function mustBeDecoded() : bool{
		return true;
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleUseItem($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
