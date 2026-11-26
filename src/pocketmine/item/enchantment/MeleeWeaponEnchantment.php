<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\item\enchantment;

use pocketmine\entity\Entity;

abstract class MeleeWeaponEnchantment extends Enchantment{

	abstract public function isApplicableTo(Entity $victim) : bool;

	abstract public function getDamageBonus(int $enchantmentLevel) : float;

	public function onPostAttack(Entity $attacker, Entity $victim, int $enchantmentLevel) : void{

	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
