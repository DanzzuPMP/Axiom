<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;
use pocketmine\utils\Binary;
use function chr;
use function ord;
use function pack;

class ActorPickRequestPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::ACTOR_PICK_REQUEST_PACKET;

	public $entityUniqueId;
	public $hotbarSlot;
    public $addUserData;

	protected function decodePayload(){
		$this->entityUniqueId = $this->getLLong();
		$this->hotbarSlot = $this->getByte();
        if($this->getProtocol() >= ProtocolInfo::PROTOCOL_465){
            $this->addUserData = $this->getBool();
        }
	}

	protected function encodePayload(){
        $this->putLLong($this->entityUniqueId);
        $this->putByte($this->hotbarSlot);
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_465){
            $this->putBool($this->addUserData);
		}
	}

	public function mustBeDecoded() : bool{
		return true;
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleActorPickRequest($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
