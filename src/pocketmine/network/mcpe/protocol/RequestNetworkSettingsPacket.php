<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;

class RequestNetworkSettingsPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::REQUEST_NETWORK_SETTINGS_PACKET;

	private int $protocolVersion;

	public function canBeSentBeforeLogin() : bool{
		return true;
	}

	public static function create(int $protocolVersion) : self{
		$result = new self;
		$result->protocolVersion = $protocolVersion;
		return $result;
	}

	public function getProtocolVersion() : int{ return $this->protocolVersion; }

	protected function decodeHeader(){
	    $this->getUnsignedVarInt();
	}

	protected function decodePayload() : void{
		$this->protocolVersion = $this->getInt();
	}

	protected function encodePayload() : void{
		$this->putInt($this->protocolVersion);
	}

	public function mustBeDecoded() : bool{
		return true;
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleRequestNetworkSettings($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
