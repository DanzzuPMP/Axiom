<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\event\player;

use pocketmine\event\Cancellable;
use pocketmine\Player;

class PlayerAnimationEvent extends PlayerEvent implements Cancellable{
	private $animationType;

	public function __construct(Player $player, int $animation){
		$this->player = $player;
		$this->animationType = $animation;
	}

	public function getAnimationType() : int{
		return $this->animationType;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
