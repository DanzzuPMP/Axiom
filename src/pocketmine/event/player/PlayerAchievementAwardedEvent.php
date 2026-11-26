<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\event\player;

use pocketmine\event\Cancellable;
use pocketmine\Player;

class PlayerAchievementAwardedEvent extends PlayerEvent implements Cancellable{
	protected $achievement;

	public function __construct(Player $player, string $achievementId){
		$this->player = $player;
		$this->achievement = $achievementId;
	}

	public function getAchievement() : string{
		return $this->achievement;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
