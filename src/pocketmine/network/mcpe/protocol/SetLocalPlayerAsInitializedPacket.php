<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;

class SetLocalPlayerAsInitializedPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::SET_LOCAL_PLAYER_AS_INITIALIZED_PACKET;

	public $entityRuntimeId;

	protected function decodePayload(){
		$this->entityRuntimeId = $this->getEntityRuntimeId();
	}

	protected function encodePayload(){
		$this->putEntityRuntimeId($this->entityRuntimeId);
	}

	public function mustBeDecoded() : bool{
		return true;
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleSetLocalPlayerAsInitialized($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
