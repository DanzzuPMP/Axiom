<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\protocol;

use pocketmine\network\mcpe\protocol\RemoveActorPacket as ModernRemoveActorPacket;

class RemoveEntityPacket extends ModernRemoveActorPacket{
	public $eid = null;

	public function prepareLegacyCompat() : void{
		if($this->eid !== null){
			$this->entityUniqueId = (int) $this->eid;
		}
	}

	protected function encodePayload(){
		$this->prepareLegacyCompat();
		parent::encodePayload();
	}
}
