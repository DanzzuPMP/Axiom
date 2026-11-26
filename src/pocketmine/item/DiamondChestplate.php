<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\item;

use pocketmine\inventory\ArmorInventory;

class DiamondChestplate extends Armor{
	public function __construct(int $meta = 0){
		parent::__construct(self::DIAMOND_CHESTPLATE, $meta, "Diamond Chestplate");
	}

	public function getDefensePoints() : int{
		return 8;
	}

	public function getMaxDurability() : int{
		return 529;
	}

	public function getArmorSlot() : int{
		return ArmorInventory::SLOT_CHEST;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
