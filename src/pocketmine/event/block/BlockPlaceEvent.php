<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\event\block;

use pocketmine\block\Block;
use pocketmine\event\Cancellable;
use pocketmine\item\Item;
use pocketmine\Player;

class BlockPlaceEvent extends BlockEvent implements Cancellable{
	protected $player;

	protected $item;

	protected $blockReplace;
	protected $blockAgainst;

	public function __construct(Player $player, Block $blockPlace, Block $blockReplace, Block $blockAgainst, Item $item){
		parent::__construct($blockPlace);
		$this->blockReplace = $blockReplace;
		$this->blockAgainst = $blockAgainst;
		$this->item = $item;
		$this->player = $player;
	}

	public function getPlayer() : Player{
		return $this->player;
	}

	public function getItem() : Item{
		return $this->item;
	}

	public function getBlockReplaced() : Block{
		return $this->blockReplace;
	}

	public function getBlockAgainst() : Block{
		return $this->blockAgainst;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
