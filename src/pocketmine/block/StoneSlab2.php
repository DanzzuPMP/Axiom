<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\block;

use pocketmine\network\mcpe\protocol\ProtocolInfo;

class StoneSlab2 extends StoneSlab{
	public const TYPE_RED_SANDSTONE = 0;
	public const TYPE_PURPUR = 1;
	public const TYPE_PRISMARINE = 2;
	public const TYPE_DARK_PRISMARINE = 3;
	public const TYPE_PRISMARINE_BRICKS = 4;
	public const TYPE_MOSSY_COBBLESTONE = 5;
	public const TYPE_SMOOTH_SANDSTONE = 6;
	public const TYPE_RED_NETHER_BRICK = 7;

	protected $id = self::STONE_SLAB2;

	public function getDoubleSlabId() : int{
		return self::DOUBLE_STONE_SLAB2;
	}

	public function getName() : string{
		static $names = [
			self::TYPE_RED_SANDSTONE => "Red Sandstone",
			self::TYPE_PURPUR => "Purpur",
			self::TYPE_PRISMARINE => "Prismarine",
			self::TYPE_DARK_PRISMARINE => "Dark Prismarine",
			self::TYPE_PRISMARINE_BRICKS => "Prismarine Bricks",
			self::TYPE_MOSSY_COBBLESTONE => "Mossy Cobblestone",
			self::TYPE_SMOOTH_SANDSTONE => "Smooth Sandstone",
			self::TYPE_RED_NETHER_BRICK => "Red Nether Brick"
		];

		return (($this->meta & 0x08) > 0 ? "Upper " : "") . ($names[$this->getVariant()] ?? "") . " Slab";
	}

	public function getBlockProtocol(int $protocol) : ?Block{
		if($protocol < ProtocolInfo::PROTOCOL_90 && $this->getVariant() !== self::TYPE_RED_SANDSTONE){
			$v = $this->getVariant();
			$mapped = ($v === self::TYPE_PURPUR) ? self::QUARTZ : (($v === self::TYPE_SMOOTH_SANDSTONE) ? self::SANDSTONE : (($v === self::TYPE_RED_NETHER_BRICK) ? self::NETHER_BRICK : self::STONE_BRICK));
			return BlockFactory::get(Block::STONE_SLAB, $mapped | ($this->meta & 0x08));
		}
		return parent::getBlockProtocol($protocol);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
