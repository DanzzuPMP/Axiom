<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\math\Vector3;
use pocketmine\network\mcpe\NetworkSession;

class ChangeDimensionPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::CHANGE_DIMENSION_PACKET;

	public $dimension;
	public $position;
	public $respawn = false;
    public $loadingScreenId = null;

	protected function decodePayload(){
		if($this->getProtocol() < ProtocolInfo::PROTOCOL_81){
			$this->dimension = $this->getInt();
			return;
		}
		$this->dimension = $this->getProtocol() >= ProtocolInfo::PROTOCOL_90 ? $this->getVarInt() : $this->getByte();
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
	    	$this->position = $this->getVector3();
		}
		$this->respawn = $this->getBool();
        if($this->getProtocol() >= ProtocolInfo::PROTOCOL_712){
            $this->loadingScreenId = $this->readOptional(fn() => $this->getLInt());
        }
	}

	protected function encodePayload(){
	    if($this->getProtocol() < ProtocolInfo::PROTOCOL_81){
	        $this->putInt($this->dimension);
	        return;
	    }
	    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
	    	$this->putVarInt($this->dimension);
	    	$this->putVector3($this->position);
	    }else{
	        $this->putByte($this->dimension);
	    }
        $this->putBool($this->respawn);
        if($this->getProtocol() >= ProtocolInfo::PROTOCOL_712){
            $this->writeOptional($this->loadingScreenId, $this->putLInt(...));
        }
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleChangeDimension($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
