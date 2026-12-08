<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\block;

use pocketmine\item\TieredTool;

class Redstone extends RedstoneSource{

	protected $id = self::REDSTONE_BLOCK;

	public function __construct(int $meta = 0){
		$this->meta = $meta;
	}

	public function getHardness() : float{
		return 5;
	}

	public function getToolType() : int{
		return BlockToolType::TYPE_PICKAXE;
	}

	public function getToolHarvestLevel() : int{
		return TieredTool::TIER_WOODEN;
	}

	public function getName() : string{
		return "Redstone Block";
	}

	public function isActivated(Block $from = null) : bool{
		return true;
	}

	public function canCalc() : bool{
		return $this->canCalcEssential();
	}

	public function canBeFlowedInto() : bool{
		return false;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
