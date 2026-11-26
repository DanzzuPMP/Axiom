<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\entity\behavior;

use pocketmine\entity\Mob;
use pocketmine\entity\passive\Villager;

class LookAtTradingPlayerBehavior extends LookAtPlayerBehavior{
	protected $mob;

	public function __construct(Mob $villager){
		parent::__construct($villager, 8);
	}

	public function canStart() : bool{
		if($this->mob->getTradingPlayer() !== null){
			$this->nearestEntity = $this->mob->getTradingPlayer();

			return true;
		}

		return false;
	}

}

/* Based on PocketMine-MP (LGPL-3.0) */
