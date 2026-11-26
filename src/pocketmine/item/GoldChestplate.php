<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\item;

use pocketmine\inventory\ArmorInventory;

class GoldChestplate extends Armor{
	public function __construct(int $meta = 0){
		parent::__construct(self::GOLD_CHESTPLATE, $meta, "Gold Chestplate");
	}

	public function getDefensePoints() : int{
		return 5;
	}

	public function getMaxDurability() : int{
		return 113;
	}

	public function getArmorSlot() : int{
		return ArmorInventory::SLOT_CHEST;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
