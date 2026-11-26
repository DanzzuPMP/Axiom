<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\item;

use pocketmine\inventory\ArmorInventory;

class DiamondLeggings extends Armor{
	public function __construct(int $meta = 0){
		parent::__construct(self::DIAMOND_LEGGINGS, $meta, "Diamond Leggings");
	}

	public function getDefensePoints() : int{
		return 6;
	}

	public function getMaxDurability() : int{
		return 496;
	}

	public function getArmorSlot() : int{
		return ArmorInventory::SLOT_LEGS;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
