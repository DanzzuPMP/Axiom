<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\item;

class Coal extends Item{
	public function __construct(int $meta = 0){
		parent::__construct(self::COAL, $meta, "Coal");
		if($this->meta === 1){
			$this->name = "Charcoal";
		}
	}

	public function getFuelTime() : int{
		return 1600;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
