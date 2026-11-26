<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\item;

class GoldenCarrot extends Food{
	public function __construct(int $meta = 0){
		parent::__construct(self::GOLDEN_CARROT, $meta, "Golden Carrot");
	}

	public function getFoodRestore() : int{
		return 6;
	}

	public function getSaturationRestore() : float{
		return 14.4;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
