<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\event\player;

use pocketmine\event\Cancellable;
use pocketmine\lang\TextContainer;
use pocketmine\Player;

class PlayerKickEvent extends PlayerEvent implements Cancellable{
	protected $quitMessage;

	protected $reason;

	public function __construct(Player $player, string $reason, $quitMessage){
		$this->player = $player;
		$this->quitMessage = $quitMessage;
		$this->reason = $reason;
	}

	public function setReason(string $reason) : void{
		$this->reason = $reason;
	}

	public function getReason() : string{
		return $this->reason;
	}

	public function setQuitMessage($quitMessage) : void{
		$this->quitMessage = $quitMessage;
	}

	public function getQuitMessage(){
		return $this->quitMessage;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
