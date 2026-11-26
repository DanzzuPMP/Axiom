<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\item\Item;
use pocketmine\network\mcpe\NetworkSession;

class ItemFrameDropItemPacket extends DataPacket{

	public const NETWORK_ID = ProtocolInfo::ITEM_FRAME_DROP_ITEM_PACKET;

	public $x;
	public $y;
	public $z;
	public $item;

	protected function decodePayload(){
		$this->getBlockPosition($this->x, $this->y, $this->z);
		if($this->getProtocol() < ProtocolInfo::PROTOCOL_101){
			$this->item = $this->getSlot();
		}
	}

	protected function encodePayload(){
		$this->putBlockPosition($this->x, $this->y, $this->z);
		if($this->getProtocol() < ProtocolInfo::PROTOCOL_101){
			$this->putSlot($this->item);
		}
	}

	public function mustBeDecoded() : bool{
		return true;
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleItemFrameDropItem($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
