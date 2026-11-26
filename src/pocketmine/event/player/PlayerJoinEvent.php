<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\event\player;

use pocketmine\lang\TextContainer;
use pocketmine\Player;

class PlayerJoinEvent extends PlayerEvent{
	protected $joinMessage;

	public function __construct(Player $player, $joinMessage){
		$this->player = $player;
		$this->joinMessage = $joinMessage;
	}

	public function setJoinMessage($joinMessage) : void{
		$this->joinMessage = $joinMessage;
	}

	public function getJoinMessage(){
		return $this->joinMessage;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
