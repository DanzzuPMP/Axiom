<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;
use pocketmine\network\mcpe\protocol\types\GraphicsMode;

class UpdateClientOptionsPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::UPDATE_CLIENT_OPTIONS_PACKET;

	private ?GraphicsMode $graphicsMode;

	public static function create(?GraphicsMode $graphicsMode) : self{
		$result = new self;
		$result->graphicsMode = $graphicsMode;
		return $result;
	}

	public function getGraphicsMode() : ?GraphicsMode{ return $this->graphicsMode; }

	protected function decodePayload() : void{
		$this->graphicsMode = $this->readOptional(fn() => GraphicsMode::fromPacket($this->getByte()));
	}

	protected function encodePayload() : void{
		$this->writeOptional($this->graphicsMode, fn(GraphicsMode $v) => $this->putByte($v->value));
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleUpdateClientOptions($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
