<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\block;

use pocketmine\item\Item;

class PistonHead extends Transparent{
	protected $id = self::PISTON_ARM_COLLISION;

	public function __construct(int $meta = 0){
		$this->meta = $meta;
	}

	public function canBeFlowedInto() : bool{
		return false;
	}

	public function isSolid() : bool{
		return true;
	}

	public function getDrops(Item $item) : array{
		return [];
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
