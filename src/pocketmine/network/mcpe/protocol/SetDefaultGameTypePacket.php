<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;

class SetDefaultGameTypePacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::SET_DEFAULT_GAME_TYPE_PACKET;

	public $gamemode;

	protected function decodePayload(){
		$this->gamemode = $this->getVarInt();
	}

	protected function encodePayload(){
		$this->putUnsignedVarInt($this->gamemode);
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleSetDefaultGameType($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
