<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol\types;

final class EditorWorldType{

	private function __construct(){
		
	}

	public const NON_EDITOR = 0;
	public const PROJECT = 1;
	public const TEST_LEVEL = 2;
	public const REALMS_UPLOAD = 3;
}

/* Based on PocketMine-MP (LGPL-3.0) */
