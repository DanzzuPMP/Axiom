<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;

class SetLastHurtByPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::SET_LAST_HURT_BY_PACKET;

	public $entityTypeId;

	protected function decodePayload(){
		$this->entityTypeId = $this->getVarInt();
	}

	protected function encodePayload(){
		$this->putVarInt($this->entityTypeId);
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleSetLastHurtBy($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
