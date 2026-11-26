<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\item;

class RawRabbit extends Food{
	public function __construct(int $meta = 0){
		parent::__construct(self::RAW_RABBIT, $meta, "Raw Rabbit");
	}

	public function getFoodRestore() : int{
		return 3;
	}

	public function getSaturationRestore() : float{
		return 1.8;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
