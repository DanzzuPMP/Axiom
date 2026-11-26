<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\event\entity;

use pocketmine\entity\projectile\Projectile;
use pocketmine\event\Cancellable;

class ProjectileLaunchEvent extends EntityEvent implements Cancellable{
	public function __construct(Projectile $entity){
		$this->entity = $entity;

	}

	public function getEntity(){
		return $this->entity;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
