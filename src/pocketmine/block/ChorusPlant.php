<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\block;

use pocketmine\item\Item;
use pocketmine\item\ItemFactory;
use pocketmine\math\AxisAlignedBB;
use pocketmine\network\mcpe\protocol\ProtocolInfo;
use function mt_rand;

class ChorusPlant extends Transparent{

	protected $id = self::CHORUS_PLANT;

	public function __construct(int $meta = 0){
		$this->meta = $meta;
	}

	public function getName() : string{
		return "Chorus Plant";
	}

	public function getHardness() : float{
		return 0.4;
	}

	public function getBlastResistance() : float{
		return 2.0;
	}

	public function getToolType() : int{
		return BlockToolType::TYPE_AXE;
	}

	protected function recalculateBoundingBox() : ?AxisAlignedBB{
		return new AxisAlignedBB(
			$this->x + 0.1875,
			$this->y,
			$this->z + 0.1875,
			$this->x + 0.8125,
			$this->y + 1,
			$this->z + 0.8125
		);
	}

	public function getDropsForCompatibleTool(Item $item) : array{
		return mt_rand(0, 1) === 1 ? [ItemFactory::get(Item::CHORUS_FRUIT, 0, 1)] : [];
	}

	public function getDropsForIncompatibleTool(Item $item) : array{
		return $this->getDropsForCompatibleTool($item);
	}

	public function getBlockProtocol(int $protocol) : ?Block{
		if($protocol < ProtocolInfo::PROTOCOL_90){
			return BlockFactory::get(Block::NETHER_BRICK_FENCE, 0);
		}
		return parent::getBlockProtocol($protocol);
	}
}
