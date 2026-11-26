<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\event\entity;

use pocketmine\entity\Entity;
use pocketmine\event\Cancellable;
use pocketmine\item\Item;

class EntityInventoryChangeEvent extends EntityEvent implements Cancellable{
	private $oldItem;
	private $newItem;
	private $slot;

	public function __construct(Entity $entity, Item $oldItem, Item $newItem, int $slot){
		$this->entity = $entity;
		$this->oldItem = $oldItem;
		$this->newItem = $newItem;
		$this->slot = $slot;
	}

	public function getSlot() : int{
		return $this->slot;
	}

	public function getNewItem() : Item{
		return $this->newItem;
	}

	public function setNewItem(Item $item) : void{
		$this->newItem = $item;
	}

	public function getOldItem() : Item{
		return $this->oldItem;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
