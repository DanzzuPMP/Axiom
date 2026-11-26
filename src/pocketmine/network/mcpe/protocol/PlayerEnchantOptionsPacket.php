<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;

class PlayerEnchantOptionsPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::PLAYER_ENCHANT_OPTIONS_PACKET;

	public function mayHaveUnreadBytes() : bool{
		return true;
	}

	protected function decodePayload() : void{
	}

	protected function encodePayload() : void{
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handlePlayerEnchantOptions($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
