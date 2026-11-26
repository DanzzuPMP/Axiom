<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\block;

class StillWater extends Water{

	protected $id = self::STILL_WATER;

	public function getName() : string{
		return "Still Water";
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
