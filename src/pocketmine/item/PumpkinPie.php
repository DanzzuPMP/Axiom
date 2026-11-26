<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\item;

class PumpkinPie extends Food{
	public function __construct(int $meta = 0){
		parent::__construct(self::PUMPKIN_PIE, $meta, "Pumpkin Pie");
	}

	public function getFoodRestore() : int{
		return 8;
	}

	public function getSaturationRestore() : float{
		return 4.8;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
