<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\block;

use pocketmine\network\mcpe\protocol\ProtocolInfo;

class DoubleStoneSlab2 extends DoubleStoneSlab{

	protected $id = self::DOUBLE_STONE_SLAB2;

	public function getSlabId() : int{
		return self::STONE_SLAB2;
	}

	public function getBlockProtocol(int $protocol) : ?Block{
		if($protocol < ProtocolInfo::PROTOCOL_90 && $this->getVariant() !== StoneSlab2::TYPE_RED_SANDSTONE){
			$v = $this->getVariant();
			$mapped = ($v === StoneSlab2::TYPE_PURPUR) ? StoneSlab::QUARTZ : (($v === StoneSlab2::TYPE_SMOOTH_SANDSTONE) ? StoneSlab::SANDSTONE : (($v === StoneSlab2::TYPE_RED_NETHER_BRICK) ? StoneSlab::NETHER_BRICK : StoneSlab::STONE_BRICK));
			return BlockFactory::get(Block::DOUBLE_STONE_SLAB, $mapped);
		}
		return parent::getBlockProtocol($protocol);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
