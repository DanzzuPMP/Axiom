<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;

class ClientboundCloseFormPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::CLIENTBOUND_CLOSE_FORM_PACKET;

	public static function create() : self{
		return new self;
	}

	protected function decodePayload() : void{
		
	}

	protected function encodePayload() : void{
		
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleClientboundCloseForm($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
