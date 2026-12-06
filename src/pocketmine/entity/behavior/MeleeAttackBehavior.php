<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\entity\behavior;

use pocketmine\entity\Mob;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\math\Vector3;
use function max;

class MeleeAttackBehavior extends Behavior{

	protected $speedMultiplier = 0;

	protected $attackCooldown = 0;
	protected $delay = 0;
	protected $lastPlayerPos;

	protected $path;

	public function __construct(Mob $mob, float $speedMultiplier){
		parent::__construct($mob);

		$this->speedMultiplier = $speedMultiplier;
		$this->mutexBits = 3;
	}

	public function canStart() : bool{
		$target = $this->mob->getTargetEntity();
		if($target === null) return false;

		$this->lastPlayerPos = $target->asVector3();

		$this->path = $this->mob->getNavigator()->findPath($target);
		return $this->path->havePath() || ($this->mob->distanceSquared($target) <= 256.0 && $this->mob->canSeeEntity($target));
	}

	public function onStart() : void{
		$this->delay = 0;
		$this->mob->getNavigator()->setPath($this->path);
		$this->mob->getNavigator()->setSpeedMultiplier($this->speedMultiplier);
	}

	public function canContinue() : bool{
		return $this->mob->getTargetEntity() !== null;
	}

	public function onTick() : void{
		if(!$this->mob->isAlive()){
			return;
		}

		$target = $this->mob->getTargetEntity();

		if($target === null){
			return;
		}elseif(!$target->isAlive()){
			$this->mob->setTargetEntity(null);
			return;
		}

		$distanceToPlayer = $this->mob->distanceSquared($target);

		--$this->delay;

		$deltaDistance = $this->lastPlayerPos->distanceSquared($target);

		if($this->delay <= 0 and $this->mob->canSeeEntity($target) and ($deltaDistance > 1 or $this->random->nextFloat() < 0.05)){
			$this->lastPlayerPos = $target->asVector3();

			$this->delay = 4 + $this->random->nextBoundedInt(7);

			if($distanceToPlayer > 1024){
				$this->delay += 10;
			}elseif($distanceToPlayer > 256){
				$this->delay += 5;
			}

			if(!$this->mob->getNavigator()->tryMoveTo($target, $this->speedMultiplier)){
				$this->delay += 15;
			}
		}

		if(!$this->mob->getNavigator()->isBusy() && $distanceToPlayer <= 256.0 && $this->mob->canSeeEntity($target)){
			$this->mob->getMoveHelper()->moveTo($target->x, $target->y, $target->z, $this->speedMultiplier);
		}

		$this->mob->getLookHelper()->setLookPositionWithEntity($target, 30, 30);

		$this->attackCooldown = max($this->attackCooldown - 1, 0);
		if($this->attackCooldown <= 0 && $distanceToPlayer < $this->getAttackReach()){
			$damage = $this->mob->getAttackDamage();
			$target->attack($event = new EntityDamageByEntityEvent($this->mob, $target, EntityDamageEvent::CAUSE_ENTITY_ATTACK, $damage));
			$this->mob->onAttack($event);
			$this->attackCooldown = 20;
		}
	}

	public function getAttackReach() : float{
		return $this->mob->width * 2.0 + $this->mob->getTargetEntity()->width;
	}

	public function onEnd() : void{
		$this->mob->pitch = 0;
		$this->attackCooldown = $this->delay = 0;
		$this->path = null;
		$this->mob->getNavigator()->clearPath();
	}

}

/* Based on PocketMine-MP (LGPL-3.0) */
