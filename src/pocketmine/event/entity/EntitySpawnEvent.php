<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\event\entity;

use pocketmine\entity\Creature;
use pocketmine\entity\Entity;
use pocketmine\entity\Human;
use pocketmine\entity\object\ItemEntity;
use pocketmine\entity\projectile\Projectile;
use pocketmine\entity\Vehicle;
use pocketmine\level\Position;

class EntitySpawnEvent extends EntityEvent{
	private $entityType;

	public function __construct(Entity $entity){
		$this->entity = $entity;
		$this->entityType = $entity::NETWORK_ID;
	}

	public function getPosition() : Position{
		return $this->entity->getPosition();
	}

	public function getType() : int{
		return $this->entityType;
	}

	public function isCreature() : bool{
		return $this->entity instanceof Creature;
	}

	public function isHuman() : bool{
		return $this->entity instanceof Human;
	}

	public function isProjectile() : bool{
		return $this->entity instanceof Projectile;
	}

	public function isVehicle() : bool{
		return $this->entity instanceof Vehicle;
	}

	public function isItem() : bool{
		return $this->entity instanceof ItemEntity;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
