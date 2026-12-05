<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\math\Vector3;
use pocketmine\network\mcpe\NetworkSession;

class SetActorMotionPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::SET_ACTOR_MOTION_PACKET;

	public $entityRuntimeId;
	public $motion;
	public $tick;

	protected function decodePayload(){
		if($this->getProtocol() < ProtocolInfo::PROTOCOL_81){
			$this->getInt(); // count
		}
		$this->entityRuntimeId = $this->getEntityRuntimeId();
	    $this->motion = $this->getVector3();
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_662){
			$this->tick = $this->getUnsignedVarLong();
		}
	}

	protected function encodePayload(){
		if($this->getProtocol() < ProtocolInfo::PROTOCOL_81){
			$this->putInt(1);
		}
		$this->putEntityRuntimeId($this->entityRuntimeId);
	    $this->putVector3($this->motion);
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_662){
			$this->putUnsignedVarLong($this->tick);
		}
	}

	public function mustBeDecoded() : bool{
		return true;
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleSetActorMotion($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
