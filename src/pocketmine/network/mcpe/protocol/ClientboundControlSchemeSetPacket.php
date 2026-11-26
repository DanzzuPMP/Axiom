<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;
use pocketmine\network\mcpe\protocol\types\ControlScheme;

class ClientboundControlSchemeSetPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::CLIENTBOUND_CONTROL_SCHEME_SET_PACKET;

	private ControlScheme $scheme;

	public static function create(ControlScheme $scheme) : self{
		$result = new self;
		$result->scheme = $scheme;
		return $result;
	}

	public function getScheme() : ControlScheme{ return $this->scheme; }

	protected function decodePayload() : void{
		$this->scheme = ControlScheme::fromPacket($this->getByte());
	}

	protected function encodePayload() : void{
		$this->putByte($this->scheme->value);
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleClientboundControlSchemeSet($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
