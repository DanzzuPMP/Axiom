<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\event\entity;

use InvalidStateException;

class EntityEffectRemoveEvent extends EntityEffectEvent{
	public function setCancelled(bool $value = true) : void{
		if($this->getEffect()->getDuration() <= 0){
			throw new InvalidStateException("Removal of expired effects cannot be cancelled");
		}
		parent::setCancelled($value);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
