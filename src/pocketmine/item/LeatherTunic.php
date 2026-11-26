<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\item;

use pocketmine\inventory\ArmorInventory;

class LeatherTunic extends Armor{
	public function __construct(int $meta = 0){
		parent::__construct(self::LEATHER_TUNIC, $meta, "Leather Tunic");
	}

	public function getDefensePoints() : int{
		return 3;
	}

	public function getMaxDurability() : int{
		return 81;
	}

	public function getArmorSlot() : int{
		return ArmorInventory::SLOT_CHEST;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
