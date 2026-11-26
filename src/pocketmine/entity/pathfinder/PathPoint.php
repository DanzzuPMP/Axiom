<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\entity\pathfinder;

use pocketmine\math\Vector2;

class PathPoint extends Vector2{

	public $fScore = 0, $gScore = 0, $height = 0;

	public function getHashCode() : int{
		return ($this->x * 397) ^ $this->y;
	}

	public function equals(Vector2 $v) : bool{
		return $this->x == $v->x and $this->y == $v->y;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
