<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol\types;

class StructureEditorData{
	public const TYPE_DATA = 0;
	public const TYPE_SAVE = 1;
	public const TYPE_LOAD = 2;
	public const TYPE_CORNER = 3;
	public const TYPE_INVALID = 4;
	public const TYPE_EXPORT = 5;

	public $structureName;
	public $filteredStructureName;
	public $structureDataField;
	public $includePlayers;
	public $showBoundingBox;
	public $structureBlockType;
	public $structureSettings;
	public $structureRedstoneSaveMove;
}

/* Based on PocketMine-MP (LGPL-3.0) */
