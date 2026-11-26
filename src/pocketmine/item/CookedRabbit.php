<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\item;

class CookedRabbit extends Food{
	public function __construct(int $meta = 0){
		parent::__construct(self::COOKED_RABBIT, $meta, "Cooked Rabbit");
	}

	public function getFoodRestore() : int{
		return 5;
	}

	public function getSaturationRestore() : float{
		return 6;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
