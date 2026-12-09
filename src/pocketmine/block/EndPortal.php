<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\block;

use pocketmine\item\Item;
use pocketmine\math\AxisAlignedBB;
use pocketmine\network\mcpe\protocol\ProtocolInfo;

class EndPortal extends Transparent{

	protected $id = self::END_PORTAL;

	public function __construct(int $meta = 0){
		$this->meta = $meta;
	}

	public function getName() : string{
		return "End Portal";
	}

	public function getLightLevel() : int{
		return 15;
	}

	public function getHardness() : float{
		return -1;
	}

	public function getBlastResistance() : float{
		return 18000000;
	}

	public function isBreakable(Item $item) : bool{
		return false;
	}

	public function canPassThrough() : bool{
		return true;
	}

	public function hasEntityCollision() : bool{
		return true;
	}

	protected function recalculateBoundingBox() : ?AxisAlignedBB{
		return null;
	}

	public function getDrops(Item $item) : array{
		return [];
	}

	public function getBlockProtocol(int $protocol) : ?Block{
		if($protocol < ProtocolInfo::PROTOCOL_90){
			// Pre-1.0 clients lack flat End Portal blocks; use air + swirling portal particles cleanly.
			return BlockFactory::get(Block::AIR, 0);
		}
		return parent::getBlockProtocol($protocol);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
