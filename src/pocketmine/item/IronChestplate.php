<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\item;

use pocketmine\inventory\ArmorInventory;

class IronChestplate extends Armor{
	public function __construct(int $meta = 0){
		parent::__construct(self::IRON_CHESTPLATE, $meta, "Iron Chestplate");
	}

	public function getDefensePoints() : int{
		return 6;
	}

	public function getMaxDurability() : int{
		return 241;
	}

	public function getArmorSlot() : int{
		return ArmorInventory::SLOT_CHEST;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
