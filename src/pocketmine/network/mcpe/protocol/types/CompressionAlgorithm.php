<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol\types;

final class CompressionAlgorithm{

	private function __construct(){
		
	}

	public const ZLIB = 0;
	public const SNAPPY = 1;

	public const NONE = 255;
}

/* Based on PocketMine-MP (LGPL-3.0) */
