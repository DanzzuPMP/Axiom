<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol\types\entity;

final class AttributeModifierOperation{

	private function __construct(){
		
	}

	public const ADD = 0;
	public const MULTIPLY_BASE = 1;
	public const MULTIPLY_TOTAL = 2;
	public const CAP = 3;
}

/* Based on PocketMine-MP (LGPL-3.0) */
