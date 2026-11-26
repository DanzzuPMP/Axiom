<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\event\entity;

use pocketmine\entity\Entity;
use pocketmine\event\Event;

abstract class EntityEvent extends Event{
	protected $entity;

	public function getEntity(){
		return $this->entity;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
