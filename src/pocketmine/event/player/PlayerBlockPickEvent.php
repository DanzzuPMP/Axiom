<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\event\player;

use pocketmine\block\Block;
use pocketmine\event\Cancellable;
use pocketmine\item\Item;
use pocketmine\Player;

class PlayerBlockPickEvent extends PlayerEvent implements Cancellable{
	private $blockClicked;
	private $resultItem;

	public function __construct(Player $player, Block $blockClicked, Item $resultItem){
		$this->player = $player;
		$this->blockClicked = $blockClicked;
		$this->resultItem = $resultItem;
	}

	public function getBlock() : Block{
		return $this->blockClicked;
	}

	public function getResultItem() : Item{
		return $this->resultItem;
	}

	public function setResultItem(Item $item) : void{
		$this->resultItem = clone $item;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
