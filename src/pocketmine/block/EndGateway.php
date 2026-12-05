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

class EndGateway extends Transparent{

	protected $id = self::END_GATEWAY;

	public function __construct(int $meta = 0){
		$this->meta = $meta;
	}

	public function getName() : string{
		return "End Gateway";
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
			// Classic 0.14 - 0.15.10 clients render animated portal/dust particles inside air core
			return BlockFactory::get(Block::AIR, 0);
		}
		return parent::getBlockProtocol($protocol);
	}
}
