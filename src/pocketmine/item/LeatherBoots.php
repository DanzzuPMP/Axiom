<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\item;

use pocketmine\inventory\ArmorInventory;

class LeatherBoots extends Armor{
	public function __construct(int $meta = 0){
		parent::__construct(self::LEATHER_BOOTS, $meta, "Leather Boots");
	}

	public function getDefensePoints() : int{
		return 1;
	}

	public function getMaxDurability() : int{
		return 66;
	}

	public function getArmorSlot() : int{
		return ArmorInventory::SLOT_FEET;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
