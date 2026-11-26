<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;

class RemoveObjectivePacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::REMOVE_OBJECTIVE_PACKET;

	public $objectiveName;

	protected function decodePayload(){
		$this->objectiveName = $this->getString();
	}

	protected function encodePayload(){
		$this->putString($this->objectiveName);
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleRemoveObjective($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
