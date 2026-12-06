<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\protocol;

use pocketmine\network\mcpe\protocol\MoveActorAbsolutePacket as ModernMoveActorAbsolutePacket;

class MoveEntityPacket extends ModernMoveActorAbsolutePacket{
	public $eid = null;
	public $x = null;
	public $y = null;
	public $z = null;
	public $entities = [];

	public function prepareLegacyCompat() : void{
		if(!empty($this->entities) && isset($this->entities[0]) && is_array($this->entities[0])){
			$e = $this->entities[0];
			$this->entityRuntimeId ??= (int) ($e[0] ?? 0);
			$this->x ??= (float) ($e[1] ?? 0);
			$this->y ??= (float) ($e[2] ?? 0);
			$this->z ??= (float) ($e[3] ?? 0);
			$this->yaw ??= (float) ($e[4] ?? 0);
			$this->headYaw ??= (float) ($e[5] ?? 0);
			$this->pitch ??= (float) ($e[6] ?? 0);
		}
		if($this->eid !== null && $this->entityRuntimeId === null){
			$this->entityRuntimeId = (int) $this->eid;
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
