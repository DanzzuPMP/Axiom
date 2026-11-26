<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\block;

abstract class Solid extends Block{

	public function isSolid() : bool{
		return true;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
