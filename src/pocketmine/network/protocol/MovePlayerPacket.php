<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\protocol;

use pocketmine\network\mcpe\protocol\MovePlayerPacket as ModernMovePlayerPacket;

class MovePlayerPacket extends ModernMovePlayerPacket{
	public $eid = null;
	public $x = null;
	public $y = null;
	public $z = null;
	public $bodyYaw = null;

	public function prepareLegacyCompat() : void{
		if($this->eid !== null && $this->entityRuntimeId === null){
			$this->entityRuntimeId = (int) $this->eid;
		}
		if($this->headYaw === null && $this->bodyYaw !== null){
			$this->headYaw = (float) $this->bodyYaw;
		}
		if($this->position === null && $this->x !== null && $this->y !== null && $this->z !== null){
			$this->position = new \pocketmine\math\Vector3((float) $this->x, (float) $this->y, (float) $this->z);
		}
	}

	protected function encodePayload(){
		$this->prepareLegacyCompat();
		parent::encodePayload();
	}
}
