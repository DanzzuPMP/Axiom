<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;
use function pack;
use function unpack;

class OnScreenTextureAnimationPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::ON_SCREEN_TEXTURE_ANIMATION_PACKET;

	public $effectId;

	protected function decodePayload() : void{
		$this->effectId = $this->getLInt(); 
	}

	protected function encodePayload() : void{
        $this->putLInt($this->effectId);
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleOnScreenTextureAnimation($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
