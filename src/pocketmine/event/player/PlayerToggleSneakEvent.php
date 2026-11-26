<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\event\player;

use pocketmine\event\Cancellable;
use pocketmine\Player;

class PlayerToggleSneakEvent extends PlayerEvent implements Cancellable{
	protected $isSneaking;

	public function __construct(Player $player, bool $isSneaking){
		$this->player = $player;
		$this->isSneaking = $isSneaking;
	}

	public function isSneaking() : bool{
		return $this->isSneaking;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
