<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\entity\behavior;

use pocketmine\entity\hostile\Slime;

class SlimeRandomDirectionBehavior extends Behavior{
	protected $mob;
	protected $randomYaw = 0;
	protected $directionTimer = 0;

	public function __construct(Slime $slime){
		parent::__construct($slime);

		$this->setMutexBits(2);
	}

	public function canStart() : bool{
		return $this->mob->getTargetEntity() === null and ($this->mob->onGround or $this->mob->isInsideOfWater() or $this->mob->isInsideOfLava());
	}

	public function onTick() : void{
		if(--$this->directionTimer <= 0){
			$this->directionTimer = 40 + $this->random->nextBoundedInt(60);
			$this->randomYaw = $this->random->nextBoundedInt(360);
		}

		$this->mob->getMoveHelper()->jumpWithYaw($this->randomYaw, false);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
