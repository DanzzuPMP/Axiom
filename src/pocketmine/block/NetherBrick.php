<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\block;

use pocketmine\item\TieredTool;
use pocketmine\network\mcpe\protocol\ProtocolInfo;

class NetherBrick extends Solid{

	public function getToolType() : int{
		return BlockToolType::TYPE_PICKAXE;
	}

	public function getToolHarvestLevel() : int{
		return TieredTool::TIER_WOODEN;
	}

	public function getHardness() : float{
		return 2;
	}

	public function getBlockProtocol(int $protocol) : ?Block{
		if($this->id === self::RED_NETHER_BRICK && $protocol < ProtocolInfo::PROTOCOL_110){
			return new self(self::NETHER_BRICK_BLOCK, 0, "Nether Bricks");
		}
		return parent::getBlockProtocol($protocol);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
