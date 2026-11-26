<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\entity\behavior;

use pocketmine\entity\hostile\Slime;
use pocketmine\Player;

class SlimeAttackBehavior extends Behavior{
	protected $mob;

	private $attackTime;

	public function __construct(Slime $slime){
		parent::__construct($slime);

		$this->setMutexBits(2);
	}

	public function canStart() : bool{
		$target = $this->mob->getTargetEntity();

		return $target === null ? false : (!$target->isAlive() ? false : !($target instanceof Player) or ($target instanceof Player && !$target->isCreative()));
	}

	public function onStart() : void{
		$this->attackTime = 300;
	}

	public function canContinue() : bool{
		return $this->canStart() and --$this->attackTime > 0;
	}

	public function onTick() : void{
		$this->mob->faceEntity($this->mob->getTargetEntity(), 10, 10);
		$this->mob->getMoveHelper()->jumpWithYaw($this->mob->yaw, $this->mob->canDamagePlayer());
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
