<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\math\Vector3;
use pocketmine\network\mcpe\NetworkSession;

class UpdateClientInputLocksPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::UPDATE_CLIENT_INPUT_LOCKS_PACKET;

	private int $flags;
	private Vector3 $position;

	public static function create(int $flags, Vector3 $position) : self{
		$result = new self;
		$result->flags = $flags;
		$result->position = $position;
		return $result;
	}

	protected function decodePayload() : void{
		$this->flags = $this->getUnsignedVarInt();
		$this->position = $this->getVector3();
	}

	protected function encodePayload() : void{
        $this->putUnsignedVarInt($this->flags);
        $this->putVector3($this->position);
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleUpdateClientInputLocks($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
