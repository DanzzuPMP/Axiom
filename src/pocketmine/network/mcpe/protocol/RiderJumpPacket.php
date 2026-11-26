<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;

class RiderJumpPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::RIDER_JUMP_PACKET;

	public $jumpStrength; 

	protected function decodePayload(){
		$this->jumpStrength = $this->getVarInt();
	}

	protected function encodePayload(){
		$this->putVarInt($this->jumpStrength);
	}

	public function mustBeDecoded() : bool{
		return true;
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleRiderJump($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
