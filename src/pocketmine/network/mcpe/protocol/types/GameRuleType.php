<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol\types;

final class GameRuleType{

	private function __construct(){
		
	}

	public const BOOL = 1;
	public const INT = 2;
	public const FLOAT = 3;
}

/* Based on PocketMine-MP (LGPL-3.0) */
