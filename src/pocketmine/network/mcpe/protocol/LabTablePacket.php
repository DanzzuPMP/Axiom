<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;

class LabTablePacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::LAB_TABLE_PACKET;

	public $uselessByte; 

	public $x;
	public $y;
	public $z;

	public $reactionType;

	protected function decodePayload(){
		$this->uselessByte = $this->getByte();
		$this->getSignedBlockPosition($this->x, $this->y, $this->z);
		$this->reactionType = $this->getByte();
	}

	protected function encodePayload(){
        $this->putByte($this->uselessByte);
		$this->putSignedBlockPosition($this->x, $this->y, $this->z);
        $this->putByte($this->reactionType);
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleLabTable($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
