<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\item;

class RawSalmon extends Food{
	public function __construct(int $meta = 0){
		parent::__construct(self::RAW_SALMON, $meta, "Raw Salmon");
	}

	public function getFoodRestore() : int{
		return 2;
	}

	public function getSaturationRestore() : float{
		return 0.2;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
