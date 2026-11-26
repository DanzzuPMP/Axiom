<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\entity;

class CreatureType{

	protected $creatureClass;
	protected $maxSpawn;
	protected $materialIn;
	protected $peacefulCreature = false;

	public function __construct(string $creatureClass, int $maxSpawn, int $materialIn, bool $peacefulCreature){
		$this->creatureClass = $creatureClass;
		$this->maxSpawn = $maxSpawn;
		$this->materialIn = $materialIn;
		$this->peacefulCreature = $peacefulCreature;
	}

	public function getCreatureClass() : string{
		return $this->creatureClass;
	}

	public function getMaxSpawn() : int{
		return $this->maxSpawn;
	}

	public function getMaterialIn() : int{
		return $this->materialIn;
	}

	public function isPeacefulCreature() : bool{
		return $this->peacefulCreature;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
