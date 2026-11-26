<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol\types;

trait GetTypeIdFromConstTrait{
	public function getTypeId() : int{
		return self::ID;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
