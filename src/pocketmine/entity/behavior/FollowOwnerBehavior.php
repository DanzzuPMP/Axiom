<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\entity\behavior;

use pocketmine\entity\Entity;
use pocketmine\entity\Tamable;
use pocketmine\Player;

class FollowOwnerBehavior extends Behavior{

	protected $speedMultiplier;
	protected $followDelay = 0;
	protected $mob;
	protected $minDistance;
	protected $maxDistance;
	protected $owner;

	public function __construct(Tamable $mob, float $speedMultiplier, float $minDistance, float $maxDistance){
		parent::__construct($mob);

		$this->minDistance = $minDistance;
		$this->maxDistance = $maxDistance;
		$this->speedMultiplier = $speedMultiplier;

		$this->mutexBits = 3;
	}

	public function canStart() : bool{
		$owner = $this->mob->getOwningEntity();

		if($owner !== null and !($owner instanceof Player and $owner->isSpectator()) and !$this->mob->isSitting() and $this->mob->distanceSquared($owner) > ($this->minDistance ** 2)){
			$this->owner = $owner;

			return true;
		}

		return false;
	}

	public function onStart() : void{
		$this->followDelay = 0;
		$this->mob->getNavigator()->setAvoidsWater(false);
	}

	public function canContinue() : bool{
		return $this->mob->getNavigator()->isBusy() and $this->mob->distanceSquared($this->owner) > ($this->maxDistance ** 2) and !$this->mob->isSitting();
	}

	public function onTick() : void{
		$this->mob->getLookHelper()->setLookPositionWithEntity($this->owner, 10, $this->mob->getVerticalFaceSpeed());

		if(!$this->mob->isSitting()){
			if(--$this->followDelay <= 0){
				$this->followDelay = 10;

				$this->mob->getNavigator()->tryMoveTo($this->owner, $this->speedMultiplier);

				if(!$this->mob->isLeashed()){
					if($this->mob->distanceSquared($this->owner) > 144){
						$this->mob->teleport($this->owner);
						$this->mob->getNavigator()->clearPath(true);
					}
				}
			}
		}
	}

	public function onEnd() : void{
		$this->mob->getNavigator()->clearPath(true);
		$this->owner = null;
		$this->mob->getNavigator()->setAvoidsWater(true);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
