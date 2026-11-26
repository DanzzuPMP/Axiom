<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\block;

class BrownMushroom extends RedMushroom{

	protected $id = self::BROWN_MUSHROOM;

	public function getName() : string{
		return "Brown Mushroom";
	}

	public function getLightLevel() : int{
		return 1;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
