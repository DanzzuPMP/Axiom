<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\event\entity;

use pocketmine\entity\Entity;

class EntityDamageByChildEntityEvent extends EntityDamageByEntityEvent{
	private $childEntityEid;

	public function __construct(Entity $damager, Entity $childEntity, Entity $entity, int $cause, float $damage, array $modifiers = []){
		$this->childEntityEid = $childEntity->getId();
		parent::__construct($damager, $entity, $cause, $damage, $modifiers);
	}

	public function getChild() : ?Entity{
		return $this->getEntity()->getLevelNonNull()->getServer()->findEntity($this->childEntityEid);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
