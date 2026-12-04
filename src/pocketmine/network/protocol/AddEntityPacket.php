<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\protocol;

use pocketmine\network\mcpe\protocol\AddActorPacket as ModernAddActorPacket;

class AddEntityPacket extends ModernAddActorPacket{
	public $eid = null;
	public $x = null;
	public $y = null;
	public $z = null;
	public $speedX = 0.0;
	public $speedY = 0.0;
	public $speedZ = 0.0;

	public function prepareLegacyCompat() : void{
		if($this->eid !== null){
			$this->entityRuntimeId = (int) $this->eid;
			$this->entityUniqueId = (int) $this->eid;
		}
		LegacyPacketHelper::applyPositionAndMotion($this);
		$this->metadata = LegacyPacketHelper::normalizeMetadata($this->metadata);
	}

	protected function encodePayload(){
		$this->prepareLegacyCompat();
		parent::encodePayload();
	}
}
