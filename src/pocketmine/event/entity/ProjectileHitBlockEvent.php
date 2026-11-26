<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\event\entity;

use pocketmine\block\Block;
use pocketmine\entity\projectile\Projectile;
use pocketmine\math\RayTraceResult;

class ProjectileHitBlockEvent extends ProjectileHitEvent{
	private $blockHit;

	public function __construct(Projectile $entity, RayTraceResult $rayTraceResult, Block $blockHit){
		parent::__construct($entity, $rayTraceResult);
		$this->blockHit = $blockHit;
	}

	public function getBlockHit() : Block{
		return $this->blockHit;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
