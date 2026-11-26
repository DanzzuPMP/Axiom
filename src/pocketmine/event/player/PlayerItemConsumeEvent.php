<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\event\player;

use pocketmine\event\Cancellable;
use pocketmine\item\Item;
use pocketmine\Player;

class PlayerItemConsumeEvent extends PlayerEvent implements Cancellable{
	private $item;

	public function __construct(Player $player, Item $item){
		$this->player = $player;
		$this->item = $item;
	}

	public function getItem() : Item{
		return clone $this->item;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
