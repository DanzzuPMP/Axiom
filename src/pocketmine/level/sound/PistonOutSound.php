<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\level\sound;

use pocketmine\math\Vector3;
use pocketmine\network\mcpe\protocol\LevelSoundEventPacket;

class PistonOutSound extends Sound{
	public function __construct(Vector3 $pos){
		parent::__construct($pos->getFloorX(), $pos->getFloorY(), $pos->getFloorZ());
	}

	public function encode(){
		$pk = new LevelSoundEventPacket();
		$pk->sound = LevelSoundEventPacket::SOUND_PISTON_OUT;
		$pk->position = $this;

		return $pk;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
