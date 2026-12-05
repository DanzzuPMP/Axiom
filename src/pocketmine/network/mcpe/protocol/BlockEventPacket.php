<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;

class BlockEventPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::BLOCK_EVENT_PACKET;

    public const TYPE_CHEST = 1;

    public const DATA_CHEST_CLOSED = 0;
    public const DATA_CHEST_OPEN = 1;

	public $x;
	public $y;
	public $z;
	public $eventType;
	public $eventData;

	protected function decodePayload(){
		$this->getBlockPosition($this->x, $this->y, $this->z);
		if($this->getProtocol() < ProtocolInfo::PROTOCOL_90){
			$this->eventType = $this->getInt();
			$this->eventData = $this->getInt();
			return;
		}
		$this->eventType = $this->getVarInt();
		$this->eventData = $this->getVarInt();
	}

	protected function encodePayload(){
		$this->putBlockPosition($this->x, $this->y, $this->z);
		if($this->getProtocol() < ProtocolInfo::PROTOCOL_90){
			$this->putInt($this->eventType);
			$this->putInt($this->eventData);
			return;
		}
		$this->putVarInt($this->eventType);
		$this->putVarInt($this->eventData);
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleBlockEvent($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
