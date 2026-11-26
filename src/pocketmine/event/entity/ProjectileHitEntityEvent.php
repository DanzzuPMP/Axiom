<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\event\entity;

use pocketmine\entity\Entity;
use pocketmine\entity\projectile\Projectile;
use pocketmine\math\RayTraceResult;

class ProjectileHitEntityEvent extends ProjectileHitEvent{
	private $entityHit;

	public function __construct(Projectile $entity, RayTraceResult $rayTraceResult, Entity $entityHit){
		parent::__construct($entity, $rayTraceResult);
		$this->entityHit = $entityHit;
	}

	public function getEntityHit() : Entity{
		return $this->entityHit;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
