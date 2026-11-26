<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\level\sound;

use pocketmine\math\Vector3;
use pocketmine\network\mcpe\protocol\LevelEventPacket;

class ButtonClickSound extends GenericSound{
	public function __construct(Vector3 $pos, float $pitch = 0){
		parent::__construct($pos, LevelEventPacket::EVENT_REDSTONE_TRIGGER, $pitch);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
