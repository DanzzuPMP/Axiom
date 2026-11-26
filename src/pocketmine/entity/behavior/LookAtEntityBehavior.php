<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\entity\behavior;

use pocketmine\entity\Entity;
use pocketmine\entity\Mob;
use pocketmine\Player;

class LookAtEntityBehavior extends Behavior{

	protected $lookDistance = 6.0;
	protected $nearestEntity;
	protected $lookTime = 0;
	protected $targetClass;

	public function __construct(Mob $mob, string $targetClass, float $lookDistance = 6.0){
		parent::__construct($mob);

		$this->lookDistance = $lookDistance;
		$this->targetClass = $targetClass;
		$this->mutexBits = 2;
	}

	public function canStart() : bool{
		if($this->random->nextFloat() < 0.02){
			$target = $this->mob->level->getNearestEntity($this->mob->asVector3(), $this->lookDistance, $this->targetClass);

			if($target !== null){
				if($target instanceof Player){
					if($target->isSpectator()){
						return false;
					}
				}

				$this->nearestEntity = $target;

				return true;
			}
		}

		return false;
	}

	public function onStart() : void{
		$this->lookTime = 40 + $this->random->nextBoundedInt(40);
	}

	public function canContinue() : bool{
		return (!$this->nearestEntity->isAlive() ? false : (($this->nearestEntity instanceof Player && $this->nearestEntity->isSpectator()) ? false : (($this->mob->distanceSquared($this->nearestEntity) > $this->lookDistance ** 2) ? false : ($this->lookTime > 0))));
	}

	public function onTick() : void{
		$this->mob->getLookHelper()->setLookPositionWithEntity($this->nearestEntity, 10, $this->mob->getVerticalFaceSpeed());
		$this->lookTime--;
	}

	public function onEnd() : void{
		$this->nearestEntity = null;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
