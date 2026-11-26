<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\event\player;

use pocketmine\Player;

class PlayerJumpEvent extends PlayerEvent{

	public function __construct(Player $player){
		$this->player = $player;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
