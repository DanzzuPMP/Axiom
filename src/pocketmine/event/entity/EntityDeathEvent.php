<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\event\entity;

use pocketmine\entity\Living;
use pocketmine\item\Item;

class EntityDeathEvent extends EntityEvent{
	private $drops = [];

	public function __construct(Living $entity, array $drops = []){
		$this->entity = $entity;
		$this->drops = $drops;
	}

	public function getEntity(){
		return $this->entity;
	}

	public function getDrops() : array{
		return $this->drops;
	}

	public function setDrops(array $drops) : void{
		$this->drops = $drops;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
