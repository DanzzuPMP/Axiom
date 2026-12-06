<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\protocol;

use pocketmine\math\Vector3;
use pocketmine\network\mcpe\protocol\SetActorMotionPacket as ModernSetActorMotionPacket;

class SetEntityMotionPacket extends ModernSetActorMotionPacket{
	public $eid = null;
	public $motionX = 0.0;
	public $motionY = 0.0;
	public $motionZ = 0.0;
	public $entities = [];

	public function prepareLegacyCompat() : void{
		if(!empty($this->entities) && isset($this->entities[0]) && is_array($this->entities[0])){
			$e = $this->entities[0];
			$this->entityRuntimeId ??= (int) ($e[0] ?? 0);
			$this->motionX = (float) ($e[1] ?? 0);
			$this->motionY = (float) ($e[2] ?? 0);
			$this->motionZ = (float) ($e[3] ?? 0);
		}
		if($this->eid !== null && $this->entityRuntimeId === null){
			$this->entityRuntimeId = (int) $this->eid;
		}
		if($this->motion === null){
			$this->motion = new Vector3((float) $this->motionX, (float) $this->motionY, (float) $this->motionZ);
		}
	}

	protected function encodePayload(){
		$this->prepareLegacyCompat();
		parent::encodePayload();
	}
}
