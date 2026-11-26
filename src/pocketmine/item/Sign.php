<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\item;

use pocketmine\block\Block;
use pocketmine\block\BlockFactory;

class Sign extends Item{
	public function __construct(int $meta = 0){
		parent::__construct(self::SIGN, $meta, "Sign");
	}

	public function getBlock() : Block{
		return BlockFactory::get(Block::SIGN_POST);
	}

	public function getMaxStackSize() : int{
		return 16;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
