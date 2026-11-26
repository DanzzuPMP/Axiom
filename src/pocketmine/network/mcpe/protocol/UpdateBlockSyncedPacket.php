<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;

class UpdateBlockSyncedPacket extends UpdateBlockPacket{
	public const NETWORK_ID = ProtocolInfo::UPDATE_BLOCK_SYNCED_PACKET;

	public $entityUniqueId = 0;
	public $uvarint64_2 = 0;

	protected function decodePayload(){
		parent::decodePayload();
		$this->entityUniqueId = $this->getUnsignedVarLong();
		$this->uvarint64_2 = $this->getUnsignedVarLong();
	}

	protected function encodePayload(){
		parent::encodePayload();
		$this->putUnsignedVarLong($this->entityUniqueId);
		$this->putUnsignedVarLong($this->uvarint64_2);
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleUpdateBlockSynced($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
