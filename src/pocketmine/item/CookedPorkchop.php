<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\item;

class CookedPorkchop extends Food{
	public function __construct(int $meta = 0){
		parent::__construct(self::COOKED_PORKCHOP, $meta, "Cooked Porkchop");
	}

	public function getFoodRestore() : int{
		return 8;
	}

	public function getSaturationRestore() : float{
		return 12.8;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
