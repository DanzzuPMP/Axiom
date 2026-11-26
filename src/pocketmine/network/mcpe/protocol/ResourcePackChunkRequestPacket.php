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

class ResourcePackChunkRequestPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::RESOURCE_PACK_CHUNK_REQUEST_PACKET;

	public $packId;
	public $chunkIndex;

	protected function decodePayload(){
		$this->packId = $this->getString();
		$this->chunkIndex = $this->getLInt();
	}

	protected function encodePayload(){
		$this->putString($this->packId);
        $this->putLInt($this->chunkIndex);
	}

	public function mustBeDecoded() : bool{
		return true;
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleResourcePackChunkRequest($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
