<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\item;

use pocketmine\inventory\ArmorInventory;

class ChainLeggings extends Armor{
	public function __construct(int $meta = 0){
		parent::__construct(self::CHAIN_LEGGINGS, $meta, "Chain Leggings");
	}

	public function getDefensePoints() : int{
		return 4;
	}

	public function getMaxDurability() : int{
		return 226;
	}

	public function getArmorSlot() : int{
		return ArmorInventory::SLOT_LEGS;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
