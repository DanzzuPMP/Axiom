<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\event\player;

use pocketmine\lang\TranslationContainer;
use pocketmine\Player;

class PlayerQuitEvent extends PlayerEvent{

	protected $quitMessage;
	protected $quitReason;

	public function __construct(Player $player, $quitMessage, string $quitReason){
		$this->player = $player;
		$this->quitMessage = $quitMessage;
		$this->quitReason = $quitReason;
	}

	public function setQuitMessage($quitMessage) : void{
		$this->quitMessage = $quitMessage;
	}

	public function getQuitMessage(){
		return $this->quitMessage;
	}

	public function getQuitReason() : string{
		return $this->quitReason;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
