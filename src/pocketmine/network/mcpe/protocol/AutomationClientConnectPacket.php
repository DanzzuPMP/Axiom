<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;

class AutomationClientConnectPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::AUTOMATION_CLIENT_CONNECT_PACKET;

	public $serverUri;

	protected function decodePayload(){
		$this->serverUri = $this->getString();
	}

	protected function encodePayload(){
		$this->putString($this->serverUri);
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleAutomationClientConnect($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
