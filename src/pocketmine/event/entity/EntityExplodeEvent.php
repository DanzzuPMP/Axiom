<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\event\entity;

use pocketmine\block\Block;
use pocketmine\entity\Entity;
use pocketmine\event\Cancellable;
use pocketmine\level\Position;

class EntityExplodeEvent extends EntityEvent implements Cancellable{
	protected $position;

	protected $blocks;

	protected $yield;

	public function __construct(Entity $entity, Position $position, array $blocks, float $yield){
		$this->entity = $entity;
		$this->position = $position;
		$this->blocks = $blocks;
		$this->yield = $yield;
	}

	public function getPosition() : Position{
		return $this->position;
	}

	public function getBlockList() : array{
		return $this->blocks;
	}

	public function setBlockList(array $blocks) : void{
		$this->blocks = $blocks;
	}

	public function getYield() : float{
		return $this->yield;
	}

	public function setYield(float $yield) : void{
		$this->yield = $yield;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
