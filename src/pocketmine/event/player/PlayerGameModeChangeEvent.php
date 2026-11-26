<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\event\player;

use pocketmine\event\Cancellable;
use pocketmine\Player;

class PlayerGameModeChangeEvent extends PlayerEvent implements Cancellable{
	protected $gamemode;

	public function __construct(Player $player, int $newGamemode){
		$this->player = $player;
		$this->gamemode = $newGamemode;
	}

	public function getNewGamemode() : int{
		return $this->gamemode;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
