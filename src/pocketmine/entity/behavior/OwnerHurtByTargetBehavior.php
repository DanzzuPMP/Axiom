<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\entity\behavior;

use pocketmine\entity\Living;
use pocketmine\entity\Tamable;

class OwnerHurtByTargetBehavior extends TargetBehavior{
	protected $mob;
	protected $revengeTimerOld = 0;
	protected $ownerAttacker;

	public function __construct(Tamable $mob){
		parent::__construct($mob, false);

		$this->mutexBits = 1;
	}

	public function canStart() : bool{
		if($this->mob->isTamed()){
			$owner = $this->mob->getOwningEntity();

			if($owner instanceof Living){
				$this->ownerAttacker = $owner->getRevengeTarget();
				$i = $owner->getRevengeTimer();

				return $i !== $this->revengeTimerOld and $this->ownerAttacker instanceof Living and $this->isSuitableTargetLocal($this->ownerAttacker, false);
			}
		}

		return false;
	}

	public function onStart() : void{
		$this->mob->setTargetEntity($this->ownerAttacker);
		$owner = $this->mob->getOwningEntity();

		if($owner instanceof Living){
			$this->revengeTimerOld = $owner->getRevengeTimer();
		}

		parent::onStart();
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
