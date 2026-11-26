<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\item;

use pocketmine\inventory\ArmorInventory;

class GoldBoots extends Armor{
	public function __construct(int $meta = 0){
		parent::__construct(self::GOLD_BOOTS, $meta, "Gold Boots");
	}

	public function getDefensePoints() : int{
		return 1;
	}

	public function getMaxDurability() : int{
		return 92;
	}

	public function getArmorSlot() : int{
		return ArmorInventory::SLOT_FEET;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
