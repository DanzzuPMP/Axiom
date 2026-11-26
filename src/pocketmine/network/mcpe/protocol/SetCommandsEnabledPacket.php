<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;

class SetCommandsEnabledPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::SET_COMMANDS_ENABLED_PACKET;

	public $enabled;

	protected function decodePayload(){
		$this->enabled = $this->getBool();
	}

	protected function encodePayload(){
        $this->putBool($this->enabled);
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleSetCommandsEnabled($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
