<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\event\entity;

use pocketmine\entity\projectile\Projectile;
use pocketmine\math\RayTraceResult;

/**
 * @allowHandle
 */
abstract class ProjectileHitEvent extends EntityEvent{
	private $rayTraceResult;

	public function __construct(Projectile $entity, RayTraceResult $rayTraceResult){
		$this->entity = $entity;
		$this->rayTraceResult = $rayTraceResult;
	}

	public function getEntity(){
		return $this->entity;
	}

	public function getRayTraceResult() : RayTraceResult{
		return $this->rayTraceResult;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
