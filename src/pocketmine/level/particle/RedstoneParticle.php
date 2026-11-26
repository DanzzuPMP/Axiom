<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\level\particle;

use pocketmine\math\Vector3;

class RedstoneParticle extends GenericParticle{
	public function __construct(Vector3 $pos, int $lifetime = 1){
		parent::__construct($pos, Particle::TYPE_REDSTONE, $lifetime);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
