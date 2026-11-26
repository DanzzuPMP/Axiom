<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;
use function chr;
use function ord;

class BlockPickRequestPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::BLOCK_PICK_REQUEST_PACKET;

	public $blockX;
	public $blockY;
	public $blockZ;
	public $addUserData = false;
	public $hotbarSlot;

	protected function decodePayload(){
		$this->getSignedBlockPosition($this->blockX, $this->blockY, $this->blockZ);
		if ($this->getProtocol() >= ProtocolInfo::PROTOCOL_130) {
	        $this->addUserData = $this->getBool();
		}
		$this->hotbarSlot = $this->getByte();
	}

	protected function encodePayload(){
		$this->putSignedBlockPosition($this->blockX, $this->blockY, $this->blockZ);
		if ($this->getProtocol() >= ProtocolInfo::PROTOCOL_130) {
            $this->putBool($this->addUserData);
		}
        $this->putByte($this->hotbarSlot);
	}

	public function mustBeDecoded() : bool{
		return true;
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleBlockPickRequest($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
