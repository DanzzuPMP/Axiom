<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol\types;

class MapTrackedObject{
	public const TYPE_ENTITY = 0;
	public const TYPE_PLAYER = 0;
	public const TYPE_BLOCK = 1;

	public $type;

	public $entityUniqueId;

	public $x;
	public $y;
	public $z;

}

/* Based on PocketMine-MP (LGPL-3.0) */
