<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\block;

use pocketmine\item\Item;
use pocketmine\item\ItemFactory;
use pocketmine\network\mcpe\protocol\ProtocolInfo;

class ChorusFlower extends Transparent{

	protected $id = self::CHORUS_FLOWER;

	public function __construct(int $meta = 0){
		$this->meta = $meta;
	}

	public function getName() : string{
		return "Chorus Flower";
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

	public function getDropsForCompatibleTool(Item $item) : array{
		return [ItemFactory::get(Item::CHORUS_FRUIT, 0, 1)];
	}

	public function getDropsForIncompatibleTool(Item $item) : array{
		return $this->getDropsForCompatibleTool($item);
	}

	public function getBlockProtocol(int $protocol) : ?Block{
		if($protocol < ProtocolInfo::PROTOCOL_90){
			return BlockFactory::get(Block::STAINED_CLAY, 2); // Magenta Stained Clay bud
		}
		return parent::getBlockProtocol($protocol);
	}
}
