<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\utils;

use LogicException;

trait NotCloneable{

	final public function __clone(){
		throw new LogicException("Cloning " . static::class . " objects is not allowed");
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
