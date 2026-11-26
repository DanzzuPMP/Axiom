<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\level\generator\populator;

use pocketmine\level\ChunkManager;
use pocketmine\utils\Random;

abstract class Populator{

	abstract public function populate(ChunkManager $level, int $chunkX, int $chunkZ, Random $random);
}

/* Based on PocketMine-MP (LGPL-3.0) */
