<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\math\Vector3;
use pocketmine\network\mcpe\NetworkSession;

class RespawnPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::RESPAWN_PACKET;

	public const SEARCHING_FOR_SPAWN = 0;
	public const READY_TO_SPAWN = 1;
	public const CLIENT_READY_TO_SPAWN = 2;

	public $position;
	public $respawnState = self::SEARCHING_FOR_SPAWN;
	public $entityRuntimeId;

	protected function decodePayload(){
		$this->position = $this->getVector3();
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_385){
	    	$this->respawnState = $this->getByte();
	    	$this->entityRuntimeId = $this->getEntityRuntimeId();
		}
	}

	protected function encodePayload(){
		$this->putVector3($this->position);
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_385){
            $this->putByte($this->respawnState);
	    	$this->putEntityRuntimeId($this->entityRuntimeId);
		}
	}

	public function mustBeDecoded() : bool{
		return true;
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleRespawn($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
