<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\block;

class PoweredRail extends RedstoneRail{
	protected $id = self::POWERED_RAIL;

	public function getName() : string{
		return "Powered Rail";
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
