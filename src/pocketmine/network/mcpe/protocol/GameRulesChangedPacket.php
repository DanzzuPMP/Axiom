<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;

class GameRulesChangedPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::GAME_RULES_CHANGED_PACKET;

	public $gameRules = [];

	protected function decodePayload(){
		$this->gameRules = $this->getGameRules();
	}

	protected function encodePayload(){
		$this->putGameRules($this->gameRules);
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleGameRulesChanged($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
