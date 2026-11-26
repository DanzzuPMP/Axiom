<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol\types;

class StructureSettings{
	public $paletteName;
	public $ignoreEntities;
	public $ignoreBlocks;
	public $structureSizeX;
	public $structureSizeY;
	public $structureSizeZ;
	public $structureOffsetX;
	public $structureOffsetY;
	public $structureOffsetZ;
	public $lastTouchedByPlayerID;
	public $rotation;
	public $mirror;
	public $integrityValue;
	public $integritySeed;
}

/* Based on PocketMine-MP (LGPL-3.0) */
