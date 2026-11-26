<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\block;

class WoodenDoor extends Door{

	public function getHardness() : float{
		return 3;
	}

	public function getToolType() : int{
		return BlockToolType::TYPE_AXE;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
