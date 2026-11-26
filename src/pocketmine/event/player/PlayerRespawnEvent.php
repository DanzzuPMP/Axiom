<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\event\player;

use pocketmine\level\Position;
use pocketmine\Player;

class PlayerRespawnEvent extends PlayerEvent{
	protected $position;

	public function __construct(Player $player, Position $position){
		$this->player = $player;
		$this->position = $position;
	}

	public function getRespawnPosition() : Position{
		return $this->position;
	}

	public function setRespawnPosition(Position $position) : void{
		$this->position = $position;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
