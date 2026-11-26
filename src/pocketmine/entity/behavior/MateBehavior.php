<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\entity\behavior;

use pocketmine\entity\Animal;
use pocketmine\entity\Entity;
use pocketmine\entity\Mob;

class MateBehavior extends Behavior{
	protected $speedMultiplier;
	protected $spawnBabyDelay = 0;
	protected $targetMate;

	public function __construct(Animal $mob, float $speedMultiplier){
		parent::__construct($mob);

		$this->speedMultiplier = $speedMultiplier;
		$this->mutexBits = 3;
	}

	public function canStart() : bool{
        if($this->mob->hasReproduceCooldown()){
            return false;
        }
		if($this->mob->isInLove()){
			$mate = $this->getNearbyMate();
			if($mate !== null){
				$this->targetMate = $mate;
				return true;
			}
		}

		return false;
	}

	public function canContinue() : bool{
		return $this->targetMate->isAlive() and $this->targetMate->isInLove() and $this->spawnBabyDelay < 60;
	}

	public function onTick() : void{
		$this->mob->getLookHelper()->setLookPositionWithEntity($this->targetMate, 10, $this->mob->getVerticalFaceSpeed());
		$this->mob->getNavigator()->tryMoveTo($this->targetMate, $this->speedMultiplier);

		$this->spawnBabyDelay++;

		if($this->spawnBabyDelay === 60 and $this->mob->distance($this->targetMate) < 9){
			$this->spawnBaby();
		}
	}

	public function onEnd() : void{
		$this->targetMate = null;
		$this->spawnBabyDelay = 0;
	}

	public function getNearbyMate() : ?Animal{
		$list = $this->mob->level->getEntities();
		$dist = 8;
		$animal = null;

		foreach($list as $entity){
			if($entity !== $this->mob and $entity instanceof Animal and $entity->isInLove() and !$entity->isBaby() and $entity->distance($this->mob) < $dist and $entity::NETWORK_ID === $this->mob::NETWORK_ID and !$entity->hasReproduceCooldown()){
				$dist = $entity->distance($this->mob);
				$animal = $entity;
			}
		}

		return $animal;
	}

	private function spawnBaby() : void{
		if($this->mob->isInLove()){
			$baby = Entity::createEntity($this->mob::NETWORK_ID, $this->mob->level, Entity::createBaseNBT($this->mob));
			$baby->setBaby(true);
			$baby->setImmobile(false);
			$baby->spawnToAll();

			$this->targetMate->setInLove(false);
            $this->targetMate->addReproduceCooldown();
			$this->mob->setInLove(false);
            $this->mob->addReproduceCooldown();
		}
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
