<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\item;

use pocketmine\block\Block;
use pocketmine\block\BlockFactory;

class PumpkinSeeds extends Item{
	public function __construct(int $meta = 0){
		parent::__construct(self::PUMPKIN_SEEDS, $meta, "Pumpkin Seeds");
	}

	public function getBlock() : Block{
		return BlockFactory::get(Block::PUMPKIN_STEM);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
