<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\protocol;

use pocketmine\network\mcpe\protocol\SetActorDataPacket as ModernSetActorDataPacket;

class SetEntityDataPacket extends ModernSetActorDataPacket{
	public $eid = null;

	public function prepareLegacyCompat() : void{
		if($this->eid !== null){
			$this->entityRuntimeId = (int) $this->eid;
		}
		$this->metadata = LegacyPacketHelper::normalizeMetadata($this->metadata);
	}

	protected function encodePayload(){
		$this->prepareLegacyCompat();
		parent::encodePayload();
	}
}
