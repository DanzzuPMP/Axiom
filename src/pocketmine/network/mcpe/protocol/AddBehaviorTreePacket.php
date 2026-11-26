<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;

class AddBehaviorTreePacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::ADD_BEHAVIOR_TREE_PACKET;

	public $behaviorTreeJson;

	protected function decodePayload(){
		$this->behaviorTreeJson = $this->getString();
	}

	protected function encodePayload(){
		$this->putString($this->behaviorTreeJson);
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleAddBehaviorTree($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
