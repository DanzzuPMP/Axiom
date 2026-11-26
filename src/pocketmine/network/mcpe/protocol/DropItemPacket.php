<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\item\Item;
use pocketmine\network\mcpe\NetworkSession;

class DropItemPacket extends DataPacket{
	const NETWORK_ID = ProtocolInfo::DROP_ITEM_PACKET;

	public $type;
	public $item;

	public function decodePayload(){
		$this->type = $this->getByte();
		$this->item = $this->getSlot();
	}

	public function encodePayload(){
        $this->putByte($this->type);
		$this->putSlot($this->item);
	}

	public function mustBeDecoded() : bool{
		return true;
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleDropItem($this);
	}

}

/* Based on PocketMine-MP (LGPL-3.0) */
