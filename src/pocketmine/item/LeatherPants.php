<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\item;

use pocketmine\inventory\ArmorInventory;

class LeatherPants extends Armor{
	public function __construct(int $meta = 0){
		parent::__construct(self::LEATHER_PANTS, $meta, "Leather Pants");
	}

	public function getDefensePoints() : int{
		return 2;
	}

	public function getMaxDurability() : int{
		return 76;
	}

	public function getArmorSlot() : int{
		return ArmorInventory::SLOT_LEGS;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
