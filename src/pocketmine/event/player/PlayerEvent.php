<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\event\player;

use pocketmine\event\Event;
use pocketmine\Player;

abstract class PlayerEvent extends Event{
	protected $player;

	public function getPlayer() : Player{
		return $this->player;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
