<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\level\sound;

use pocketmine\math\Vector3;
use pocketmine\network\mcpe\protocol\DataPacket;

abstract class Sound extends Vector3{

	abstract public function encode();

}

/* Based on PocketMine-MP (LGPL-3.0) */
