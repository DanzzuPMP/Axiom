<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\event\entity;

use pocketmine\entity\Human;
use pocketmine\event\Cancellable;

class EntityConsumeTotemEvent extends EntityEvent implements Cancellable{
	protected $entity;

	public function __construct(Human $consumer){
		$this->entity = $consumer;
	}

	public function getEntity() : Human{
		return $this->entity;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
