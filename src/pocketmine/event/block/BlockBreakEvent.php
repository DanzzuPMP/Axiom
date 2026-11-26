<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\event\block;

use InvalidArgumentException;
use pocketmine\block\Block;
use pocketmine\event\Cancellable;
use pocketmine\item\Item;
use pocketmine\Player;

class BlockBreakEvent extends BlockEvent implements Cancellable{
	protected $player;

	protected $item;

	protected $instaBreak = false;
	protected $blockDrops = [];
	protected $xpDrops;

	public function __construct(Player $player, Block $block, Item $item, array $drops, bool $instaBreak = false, int $xpDrops = 0){
		parent::__construct($block);
		$this->item = $item;
		$this->player = $player;

		$this->instaBreak = $instaBreak;
		$this->setDrops($drops);
		$this->xpDrops = $xpDrops;
	}

	public function getPlayer() : Player{
		return $this->player;
	}

	public function getItem() : Item{
		return $this->item;
	}

	public function getInstaBreak() : bool{
		return $this->instaBreak;
	}

	public function setInstaBreak(bool $instaBreak) : void{
		$this->instaBreak = $instaBreak;
	}

	public function getDrops() : array{
		return $this->blockDrops;
	}

	public function setDrops(array $drops) : void{
		$this->setDropsVariadic(...$drops);
	}

	public function setDropsVariadic(Item ...$drops) : void{
		$this->blockDrops = $drops;
	}

	public function getXpDropAmount() : int{
		return $this->xpDrops;
	}

	public function setXpDropAmount(int $amount) : void{
		if($amount < 0){
			throw new InvalidArgumentException("Amount must be at least zero");
		}
		$this->xpDrops = $amount;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
