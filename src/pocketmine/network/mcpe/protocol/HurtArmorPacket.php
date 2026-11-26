<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;

class HurtArmorPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::HURT_ARMOR_PACKET;

	public $cause;
	public $health;
    public $armorSlotFlags;

	protected function decodePayload(){
	    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_401){
			$this->cause = $this->getVarInt();
	    }
		$this->health = $this->getProtocol() >= ProtocolInfo::PROTOCOL_90 ? $this->getVarInt() : $this->getByte();
        if($this->getProtocol() >= ProtocolInfo::PROTOCOL_465){
			$this->armorSlotFlags = $this->getUnsignedVarLong();
        }
	}

	protected function encodePayload(){
	    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_401){
			$this->putVarInt($this->cause);
	    }
	    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
	    	$this->putVarInt($this->health);
	    }else{
	        $this->putByte($this->health);
	    }
        if($this->getProtocol() >= ProtocolInfo::PROTOCOL_465){
			$this->putUnsignedVarLong($this->armorSlotFlags);
        }
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleHurtArmor($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
