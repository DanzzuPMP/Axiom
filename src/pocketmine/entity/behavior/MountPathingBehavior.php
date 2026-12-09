<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\entity\behavior;

use pocketmine\entity\passive\AbstractHorse;
use pocketmine\entity\utils\RandomPositionGenerator;
use pocketmine\network\mcpe\protocol\ActorEventPacket;

class MountPathingBehavior extends Behavior{

	protected $rideTime = 0;
	protected $mob;

	public function __construct(AbstractHorse $mob){
		parent::__construct($mob);

		$this->mutexBits = 7;
	}

	public function canStart() : bool{
		return $this->mob->getRiddenByEntity() !== null;
	}

	public function onTick() : void{
		// Taming & wild-buck timing is handled uniformly inside AbstractHorse::onUpdate()
		// so horses can also be tamed when experimental ambient Mob AI is disabled.
		$this->mutexBits = 2;
	}

	public function onEnd() : void{
		$this->rideTime = 0;

		$this->mob->setRearing(false);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
