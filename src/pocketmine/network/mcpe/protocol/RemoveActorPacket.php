<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;

class RemoveActorPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::REMOVE_ACTOR_PACKET;

	public $entityUniqueId;

	protected function decodePayload(){
		$this->entityUniqueId = $this->getEntityUniqueId();
	}

	protected function encodePayload(){
		$this->putEntityUniqueId($this->entityUniqueId);
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleRemoveActor($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
