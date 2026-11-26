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

class PlayerItemHeldEvent extends PlayerEvent implements Cancellable{
	private $item;
	private $hotbarSlot;

	public function __construct(Player $player, Item $item, int $hotbarSlot){
		$this->player = $player;
		$this->item = $item;
		$this->hotbarSlot = $hotbarSlot;
	}

	public function getSlot() : int{
		return $this->hotbarSlot;
	}

	public function getItem() : Item{
		return $this->item;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
