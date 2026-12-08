<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\item;

use pocketmine\block\Block;
use pocketmine\block\BlockFactory;
use pocketmine\utils\Color;

class Dye extends Item{
	public function __construct(int $meta = 0){
		parent::__construct(self::DYE, $meta, "Dye");
	}

	public function getBlock() : Block{
		if($this->meta === 3){
			return BlockFactory::get(Block::COCOA_BLOCK);
		}
		return parent::getBlock();
	}

	public function getColorFromMeta() : Color{
		return match ($this->meta) {
			default => new Color(0xf0, 0xf0, 0xf0),
			1 => new Color(0xf9, 0x80, 0x1d),
			2 => new Color(0xc7, 0x4e, 0xbd),
			3 => new Color(0x3a, 0xb3, 0xda),
			4 => new Color(0xfe, 0xd8, 0x3d),
			5 => new Color(0x80, 0xc7, 0x1f),
			6 => new Color(0xf3, 0x8b, 0xaa),
			7 => new Color(0x47, 0x4f, 0x52),
			8 => new Color(0x9d, 0x9d, 0x97),
			9 => new Color(0x16, 0x9c, 0x9c),
			10 => new Color(0x89, 0x32, 0xb8),
			11 => new Color(0x3c, 0x44, 0xaa),
			12 => new Color(0x83, 0x54, 0x32),
			13 => new Color(0x5e, 0x7c, 0x16),
			14 => new Color(0xb0, 0x2e, 0x26),
			15 => new Color(0x1d, 0x1d, 0x21)
		};
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
