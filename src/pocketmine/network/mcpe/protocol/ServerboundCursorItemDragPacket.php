<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;

class ServerboundCursorItemDragPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::SERVERBOUND_CURSOR_ITEM_DRAG_PACKET;

	public int $state = 0;

	protected function decodePayload() : void{
		$this->state = $this->getByte();
	}

	protected function encodePayload() : void{
		$this->putByte($this->state);
	}

	public function mustBeDecoded() : bool{
		return true;
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleServerboundCursorItemDrag($this);
	}
}
