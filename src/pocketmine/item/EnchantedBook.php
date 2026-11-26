<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\item;

class EnchantedBook extends Item{
	public function __construct(int $meta = 0){
		parent::__construct(Item::ENCHANTED_BOOK, $meta, "Enchanted Book");
	}

	public function getMaxStackSize() : int{
		return 1;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
