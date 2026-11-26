<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\item;

use pocketmine\inventory\ArmorInventory;

class GoldLeggings extends Armor{
	public function __construct(int $meta = 0){
		parent::__construct(self::GOLD_LEGGINGS, $meta, "Gold Leggings");
	}

	public function getDefensePoints() : int{
		return 3;
	}

	public function getMaxDurability() : int{
		return 106;
	}

	public function getArmorSlot() : int{
		return ArmorInventory::SLOT_LEGS;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
