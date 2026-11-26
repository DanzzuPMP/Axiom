<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;

class ServerSettingsRequestPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::SERVER_SETTINGS_REQUEST_PACKET;

	protected function decodePayload(){
		
	}

	protected function encodePayload(){
		
	}

	public function mustBeDecoded() : bool{
		return true;
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleServerSettingsRequest($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
