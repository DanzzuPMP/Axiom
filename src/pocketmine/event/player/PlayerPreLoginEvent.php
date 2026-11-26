<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\event\player;

use pocketmine\event\Cancellable;
use pocketmine\Player;

class PlayerPreLoginEvent extends PlayerEvent implements Cancellable{
	protected $kickMessage;

	public function __construct(Player $player, string $kickMessage){
		$this->player = $player;
		$this->kickMessage = $kickMessage;
	}

	public function setKickMessage(string $kickMessage) : void{
		$this->kickMessage = $kickMessage;
	}

	public function getKickMessage() : string{
		return $this->kickMessage;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
