<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\event\player;

use pocketmine\block\Block;
use pocketmine\Player;

class PlayerBedLeaveEvent extends PlayerEvent{
	private $bed;

	public function __construct(Player $player, Block $bed){
		$this->player = $player;
		$this->bed = $bed;
	}

	public function getBed() : Block{
		return $this->bed;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
