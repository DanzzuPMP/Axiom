<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;

class ScriptCustomEventPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::SCRIPT_CUSTOM_EVENT_PACKET;

	public $eventName;
	public $eventData;

	protected function decodePayload(){
		$this->eventName = $this->getString();
		$this->eventData = $this->getString();
	}

	protected function encodePayload(){
		$this->putString($this->eventName);
		$this->putString($this->eventData);
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleScriptCustomEvent($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
