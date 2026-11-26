<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\tile;

use pocketmine\inventory\Inventory;

interface Container{
	public const TAG_ITEMS = "Items";
	public const TAG_LOCK = "Lock";

	public function getInventory();

	public function getRealInventory();

	public function canOpenWith(string $key) : bool;
}

/* Based on PocketMine-MP (LGPL-3.0) */
