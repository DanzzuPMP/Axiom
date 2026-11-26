<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\item;

use pocketmine\math\Vector3;
use pocketmine\Player;

class EmptyMap extends Item{

	public const TYPE_EXPLORER_MAP = 2;

	public function __construct(int $meta = 0){
		parent::__construct(self::EMPTY_MAP, $meta, "Empty Map");
	}

	public function onClickAir(Player $player, Vector3 $directionVector) : bool{
		

		return true;
	}

	public function getMaxStackSize() : int{
		return 1;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
