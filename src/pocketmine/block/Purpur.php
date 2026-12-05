<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\block;

use pocketmine\network\mcpe\protocol\ProtocolInfo;

class Purpur extends Quartz{

	protected $id = self::PURPUR_BLOCK;

	public function getName() : string{
		static $names = [
			self::NORMAL => "Purpur Block",
			self::CHISELED => "Chiseled Purpur", 
			self::PILLAR => "Purpur Pillar"
		];

		return $names[$this->getVariant()] ?? "Unknown";
	}

	public function getHardness() : float{
		return 1.5;
	}

	public function getBlastResistance() : float{
		return 30;
	}

	public function getBlockProtocol(int $protocol) : ?Block{
		if($protocol < ProtocolInfo::PROTOCOL_90){
			if($this->getVariant() === self::PILLAR){
				return BlockFactory::get(Block::QUARTZ_BLOCK, Quartz::PILLAR);
			}
			if($this->getVariant() === self::CHISELED){
				return BlockFactory::get(Block::STAINED_CLAY, 2);
			}
			return BlockFactory::get(Block::STAINED_CLAY, 10);
		}
		return parent::getBlockProtocol($protocol);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
