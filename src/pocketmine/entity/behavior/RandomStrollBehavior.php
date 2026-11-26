<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\entity\behavior;

use pocketmine\entity\Mob;
use pocketmine\entity\utils\RandomPositionGenerator;
use pocketmine\math\Vector3;

class RandomStrollBehavior extends Behavior{

	protected $speedMultiplier = 1.0;
	protected $chance = 120;
	protected $targetPos;

	public function __construct(Mob $mob, float $speedMultiplier = 1.0, int $chance = 120){
		parent::__construct($mob);

		$this->speedMultiplier = $speedMultiplier;
		$this->chance = $chance;
		$this->mutexBits = 1;
	}

	public function canStart() : bool{
		if($this->random->nextBoundedInt($this->chance) === 0){
			$pos = RandomPositionGenerator::findRandomTargetBlock($this->mob, 10, 7);

			if($pos === null) return false;

			$this->targetPos = $pos;

			return true;
		}

		return false;
	}

	public function canContinue() : bool{
		return $this->mob->getNavigator()->isBusy();
	}

	public function onStart() : void{
		$this->mob->getNavigator()->tryMoveTo($this->targetPos, $this->speedMultiplier);
	}

	public function onEnd() : void{
		$this->targetPos = null;
		$this->mob->getNavigator()->clearPath();
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
