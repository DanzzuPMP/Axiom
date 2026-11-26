<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\block;

class StillLava extends Lava{

	protected $id = self::STILL_LAVA;

	public function getName() : string{
		return "Still Lava";
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
