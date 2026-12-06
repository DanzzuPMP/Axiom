<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\protocol;

use pocketmine\network\mcpe\protocol\ActorEventPacket as ModernActorEventPacket;

class EntityEventPacket extends ModernActorEventPacket{
	public $eid = null;

	public function prepareLegacyCompat() : void{
		if($this->eid !== null && $this->entityRuntimeId === null){
			$this->entityRuntimeId = (int) $this->eid;
		}
	}

	protected function encodePayload(){
		$this->prepareLegacyCompat();
		parent::encodePayload();
	}
}
