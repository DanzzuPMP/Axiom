<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\block;

class StickyPiston extends Piston{
	protected $id = self::STICKY_PISTON;

	public function __construct(int $meta = 0){
		$this->meta = $meta;
	}

	public function isSticky() : bool{
		return true;
 	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
