<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\item;

use pocketmine\inventory\ArmorInventory;

class ChainHelmet extends Armor{
	public function __construct(int $meta = 0){
		parent::__construct(self::CHAIN_HELMET, $meta, "Chainmail Helmet");
	}

	public function getDefensePoints() : int{
		return 2;
	}

	public function getMaxDurability() : int{
		return 166;
	}

	public function getArmorSlot() : int{
		return ArmorInventory::SLOT_HEAD;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
