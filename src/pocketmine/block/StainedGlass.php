<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\block;

use pocketmine\block\utils\ColorBlockMetaHelper;
use pocketmine\network\mcpe\protocol\ProtocolInfo;

class StainedGlass extends Glass{

	protected $id = self::STAINED_GLASS;

	public function getName() : string{
		return ColorBlockMetaHelper::getColorFromMeta($this->getVariant()) . " Stained Glass";
	}

	public function getBlockProtocol(int $protocol) : ?Block{
		if($protocol < ProtocolInfo::PROTOCOL_130){
			return BlockFactory::get(Block::GLASS);
		}
		return null;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
