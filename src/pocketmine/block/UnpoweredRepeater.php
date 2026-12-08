<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\block;

use pocketmine\item\Item;
use pocketmine\Player;

class UnpoweredRepeater extends PoweredRepeater{
	protected $id = self::UNPOWERED_REPEATER;

	public function __construct(int $meta = 0){
		$this->meta = $meta;
	}

	public function getName() : string{
		return "Unpowered Repeater";
	}

	public function getStrength() : int{
		return 0;
	}

	public function isActivated(Block $from = null) : bool{
		return false;
	}

	public function onBreak(Item $item, Player $player = null) : bool{
		$this->getLevelNonNull()->setBlock($this, BlockFactory::get(Block::AIR), true, true);
		$this->getLevelNonNull()->setBlockTempData($this);
		return true;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
