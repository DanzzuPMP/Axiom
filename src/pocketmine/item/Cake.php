<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\item;

use pocketmine\block\Block;
use pocketmine\block\BlockFactory;

class Cake extends Item{
	public function __construct(int $meta = 0){
		parent::__construct(self::CAKE, $meta, "Cake");
	}

	public function getBlock() : Block{
		return BlockFactory::get(Block::CAKE_BLOCK);
	}

	public function getMaxStackSize() : int{
		return 1;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
