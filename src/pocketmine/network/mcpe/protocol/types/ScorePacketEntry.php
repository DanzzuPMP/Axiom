<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol\types;

class ScorePacketEntry{
	public const TYPE_PLAYER = 1;
	public const TYPE_ENTITY = 2;
	public const TYPE_FAKE_PLAYER = 3;

	public $scoreboardId;
	public $objectiveName;
	public $score;

	public $type;

	public $entityUniqueId;
	public $customName;
}

/* Based on PocketMine-MP (LGPL-3.0) */
