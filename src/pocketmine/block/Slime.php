<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\block;

use pocketmine\entity\Entity;

class Slime extends Solid{

	protected $id = self::SLIME_BLOCK;

	public function __construct(){

	}

	public function hasEntityCollision() : bool{
		return true;
	}

	public function getHardness() : float{
		return 0;
	}

	public function getName() : string{
		return "Slime Block";
	}

	public function onEntityCollideUpon(Entity $entity) : void{
		$entity->resetFallDistance();
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
