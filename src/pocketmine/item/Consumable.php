<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\item;

use pocketmine\block\Block;
use pocketmine\entity\EffectInstance;
use pocketmine\entity\Living;

interface Consumable{

	public function getResidue();

	public function getAdditionalEffects() : array;

	public function onConsume(Living $consumer);
}

/* Based on PocketMine-MP (LGPL-3.0) */
