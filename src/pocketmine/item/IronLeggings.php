<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\item;

use pocketmine\inventory\ArmorInventory;

class IronLeggings extends Armor{
	public function __construct(int $meta = 0){
		parent::__construct(self::IRON_LEGGINGS, $meta, "Iron Leggings");
	}

	public function getDefensePoints() : int{
		return 5;
	}

	public function getMaxDurability() : int{
		return 226;
	}

	public function getArmorSlot() : int{
		return ArmorInventory::SLOT_LEGS;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
