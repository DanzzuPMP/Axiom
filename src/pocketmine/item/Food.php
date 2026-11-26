<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\item;

use pocketmine\entity\Living;

abstract class Food extends Item implements FoodSource{
	public function requiresHunger() : bool{
		return true;
	}

	public function getResidue(){
		return ItemFactory::get(Item::AIR, 0, 0);
	}

	public function getAdditionalEffects() : array{
		return [];
	}

	public function onConsume(Living $consumer){

	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
