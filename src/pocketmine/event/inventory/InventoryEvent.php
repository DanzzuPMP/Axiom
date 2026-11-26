<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\event\inventory;

use pocketmine\entity\Human;
use pocketmine\event\Event;
use pocketmine\inventory\Inventory;

abstract class InventoryEvent extends Event{
	protected $inventory;

	public function __construct(Inventory $inventory){
		$this->inventory = $inventory;
	}

	public function getInventory() : Inventory{
		return $this->inventory;
	}

	public function getViewers() : array{
		return $this->inventory->getViewers();
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
