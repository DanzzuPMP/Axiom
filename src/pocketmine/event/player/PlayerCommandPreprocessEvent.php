<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\event\player;

use pocketmine\event\Cancellable;
use pocketmine\Player;

class PlayerCommandPreprocessEvent extends PlayerEvent implements Cancellable{
	protected $message;

	public function __construct(Player $player, string $message){
		$this->player = $player;
		$this->message = $message;
	}

	public function getMessage() : string{
		return $this->message;
	}

	public function setMessage(string $message) : void{
		$this->message = $message;
	}

	public function setPlayer(Player $player) : void{
		$this->player = $player;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
