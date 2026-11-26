<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\item;

use pocketmine\inventory\ArmorInventory;

class DiamondHelmet extends Armor{
	public function __construct(int $meta = 0){
		parent::__construct(self::DIAMOND_HELMET, $meta, "Diamond Helmet");
	}

	public function getDefensePoints() : int{
		return 3;
	}

	public function getMaxDurability() : int{
		return 364;
	}

	public function getArmorSlot() : int{
		return ArmorInventory::SLOT_HEAD;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
