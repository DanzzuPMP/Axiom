<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\utils;

use SplPriorityQueue;

class ReversePriorityQueue extends SplPriorityQueue{

	public function compare(mixed $priority1, mixed $priority2) : int{
		return (int) -($priority1 - $priority2);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
