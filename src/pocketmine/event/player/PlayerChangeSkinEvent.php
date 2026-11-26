<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\event\player;

use InvalidArgumentException;
use pocketmine\entity\Skin;
use pocketmine\event\Cancellable;
use pocketmine\Player;

class PlayerChangeSkinEvent extends PlayerEvent implements Cancellable{
	private $oldSkin;
	private $newSkin;

	public function __construct(Player $player, Skin $oldSkin, Skin $newSkin){
		$this->player = $player;
		$this->oldSkin = $oldSkin;
		$this->newSkin = $newSkin;
	}

	public function getOldSkin() : Skin{
		return $this->oldSkin;
	}

	public function getNewSkin() : Skin{
		return $this->newSkin;
	}

	public function setNewSkin(Skin $skin) : void{
		$skin->validate();
		$this->newSkin = $skin;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
