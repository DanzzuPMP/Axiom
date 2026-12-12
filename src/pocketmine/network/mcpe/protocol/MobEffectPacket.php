<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;

class MobEffectPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::MOB_EFFECT_PACKET;

	public const EVENT_ADD = 1;
	public const EVENT_MODIFY = 2;
	public const EVENT_REMOVE = 3;

	public $entityRuntimeId;
	public $eventId;
	public $effectId;
	public $amplifier = 0;
	public $particles = true;
	public $duration = 0;
	public $tick = 0;
	public $ambient = false;

	protected function decodePayload(){
		$this->entityRuntimeId = $this->getEntityRuntimeId();
		$this->eventId = $this->getByte();
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
	   	    $this->effectId = $this->getVarInt();
	    	$this->amplifier = $this->getVarInt();
		}else{
		    $this->effectId = $this->getByte();
		    $this->amplifier = $this->getByte();
		}
		$this->particles = $this->getBool();
		$this->duration = $this->getProtocol() >= ProtocolInfo::PROTOCOL_90 ? $this->getVarInt() : $this->getInt();
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_662){
			if($this->getProtocol() >= ProtocolInfo::PROTOCOL_748){
				$this->tick = $this->getUnsignedVarLong();
			}else{
			    $this->tick = $this->getLLong();
			}
			if($this->getProtocol() >= ProtocolInfo::PROTOCOL_898){
				$this->ambient = $this->getBool();
			}
		}
	}

	protected function encodePayload(){
        $this->putEntityRuntimeId($this->entityRuntimeId);
        $this->putByte($this->eventId);
        if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
	    	$this->putVarInt($this->effectId);
	    	$this->putVarInt($this->amplifier);
        }else{
            $this->putByte($this->effectId);
            $this->putByte($this->amplifier);
        }
        $this->putBool($this->particles);
        if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
		    $this->putVarInt($this->duration);
        }else{
            $this->putInt($this->duration);
        }
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_662){
			if($this->getProtocol() >= ProtocolInfo::PROTOCOL_748){
				$this->putUnsignedVarLong($this->tick);
			}else{
			    $this->putLLong($this->tick);
			}
			if($this->getProtocol() >= ProtocolInfo::PROTOCOL_898){
				$this->putBool($this->ambient);
			}
		}
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleMobEffect($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
