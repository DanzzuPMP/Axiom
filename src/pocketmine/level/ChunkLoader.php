<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\level;

use pocketmine\block\Block;
use pocketmine\level\format\Chunk;
use pocketmine\math\Vector3;

interface ChunkLoader{

	public function getLoaderId() : int;

	public function isLoaderActive() : bool;

	public function getPosition();

	public function getX();

	public function getZ();

	public function getLevel();

	public function onChunkChanged(Chunk $chunk);

	public function onChunkLoaded(Chunk $chunk);

	public function onChunkUnloaded(Chunk $chunk);

	public function onChunkPopulated(Chunk $chunk);

	public function onBlockChanged(Vector3 $block);

}

/* Based on PocketMine-MP (LGPL-3.0) */
