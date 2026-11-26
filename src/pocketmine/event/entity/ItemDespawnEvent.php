<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\event\entity;

use pocketmine\entity\object\ItemEntity;
use pocketmine\event\Cancellable;

class ItemDespawnEvent extends EntityEvent implements Cancellable{

	public function __construct(ItemEntity $item){
		$this->entity = $item;

	}

	public function getEntity(){
		return $this->entity;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
