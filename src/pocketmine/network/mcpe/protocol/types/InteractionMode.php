<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol\types;

final class InteractionMode{
	private function __construct(){
		
	}

	public const TOUCH = 0;
	public const CROSSHAIR = 1;
	public const CLASSIC = 2; 
}

/* Based on PocketMine-MP (LGPL-3.0) */
