<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\event;

interface Cancellable{
	public function isCancelled() : bool;

	public function setCancelled(bool $value = true);
}

/* Based on PocketMine-MP (LGPL-3.0) */
