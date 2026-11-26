<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;

class ActorFallPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::ACTOR_FALL_PACKET;

	public $entityRuntimeId;
	public $fallDistance;
	public $isInVoid;

	protected function decodePayload(){
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_110){
	    	$this->entityRuntimeId = $this->getEntityRuntimeId();
	    	$this->fallDistance = $this->getLFloat();
	    	$this->isInVoid = $this->getBool();
		}else{
			$this->fallDistance = $this->getLFloat();
		}
	}

	protected function encodePayload(){
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_110){
		    $this->putEntityRuntimeId($this->entityRuntimeId);
            $this->putLFloat($this->fallDistance);
            $this->putBool($this->isInVoid);
		}else{
            $this->putLFloat($this->fallDistance);
		}
	}

	public function mustBeDecoded() : bool{
		return true;
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleActorFall($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
