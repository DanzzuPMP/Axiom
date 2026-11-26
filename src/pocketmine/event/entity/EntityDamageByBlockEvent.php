<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\event\entity;

use pocketmine\block\Block;
use pocketmine\entity\Entity;

class EntityDamageByBlockEvent extends EntityDamageEvent{
	private $damager;

	public function __construct(Block $damager, Entity $entity, int $cause, float $damage, array $modifiers = []){
		$this->damager = $damager;
		parent::__construct($entity, $cause, $damage, $modifiers);
	}

	public function getDamager() : Block{
		return $this->damager;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
