<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;

class NpcRequestPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::NPC_REQUEST_PACKET;

	public $entityRuntimeId;
	public $requestType;
	public $commandString;
	public $actionType;
    public $sceneName;

	protected function decodePayload(){
		$this->entityRuntimeId = $this->getEntityRuntimeId();
		$this->requestType = $this->getByte();
		$this->commandString = $this->getString();
		$this->actionType = $this->getByte();
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_448){
		    $this->sceneName = $this->getString();
		}
	}

	protected function encodePayload(){
		$this->putEntityRuntimeId($this->entityRuntimeId);
        $this->putByte($this->requestType);
		$this->putString($this->commandString);
        $this->putByte($this->actionType);
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_448){
		    $this->putString($this->sceneName);
		}
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleNpcRequest($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
