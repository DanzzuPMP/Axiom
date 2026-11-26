<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;

class SubClientLoginPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::SUB_CLIENT_LOGIN_PACKET;

	public $connectionRequestData;

	protected function decodePayload(){
		$this->connectionRequestData = $this->getString();
	}

	protected function encodePayload(){
		$this->putString($this->connectionRequestData);
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleSubClientLogin($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
