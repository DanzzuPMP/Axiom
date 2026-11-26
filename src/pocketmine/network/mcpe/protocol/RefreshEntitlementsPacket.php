<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;

class RefreshEntitlementsPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::REFRESH_ENTITLEMENTS_PACKET;

	public static function create() : self{
		return new self;
	}

	protected function decodePayload(){
		
	}

	protected function encodePayload(){
		
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleRefreshEntitlements($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
