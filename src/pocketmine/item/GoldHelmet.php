<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\item;

use pocketmine\inventory\ArmorInventory;

class GoldHelmet extends Armor{
	public function __construct(int $meta = 0){
		parent::__construct(self::GOLD_HELMET, $meta, "Gold Helmet");
	}

	public function getDefensePoints() : int{
		return 2;
	}

	public function getMaxDurability() : int{
		return 78;
	}

	public function getArmorSlot() : int{
		return ArmorInventory::SLOT_HEAD;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
