<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;

class PlayerInputPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::PLAYER_INPUT_PACKET;

	public $motionX;
	public $motionY;
	public $jumping;
	public $sneaking;

	protected function decodePayload(){
	    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
	        $this->motionX = $this->getLFloat();
	        $this->motionY = $this->getLFloat();
	    }else{
	        $this->motionX = $this->getFloat();
	        $this->motionY = $this->getFloat();
	    }
	    $this->jumping = $this->getBool();
	    $this->sneaking = $this->getBool();
	}

	protected function encodePayload(){
	    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
            $this->putLFloat($this->motionX);
            $this->putLFloat($this->motionY);
	    }else{
            $this->putFloat($this->motionX);
            $this->putFloat($this->motionY);
	    }
        $this->putBool($this->jumping);
        $this->putBool($this->sneaking);
	}

	public function mustBeDecoded() : bool{
		return true;
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handlePlayerInput($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
