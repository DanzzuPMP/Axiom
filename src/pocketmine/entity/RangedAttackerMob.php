<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\entity;

interface RangedAttackerMob{

	public function onRangedAttackToTarget(Entity $target, float $power) : void;
}

/* Based on PocketMine-MP (LGPL-3.0) */
