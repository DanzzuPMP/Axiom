<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\inventory;

interface Recipe{

	public function registerToCraftingManager(CraftingManager $manager, ?int $protocol = null) : void;
}

/* Based on PocketMine-MP (LGPL-3.0) */
