<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\level\generator\populator;

use pocketmine\level\ChunkManager;
use pocketmine\level\format\Chunk;

/**
 * ChunkManager proxy that forwards all reads to the underlying 3x3 manager while
 * clipping all block writes strictly to a single target chunk (0..15, 0..15).
 * Prevents cross-chunk tree/structure clipping and chunk-order race conditions.
 */
final class ClippedChunkManager implements ChunkManager{

	private ChunkManager $inner;
	private int $minX;
	private int $maxX;
	private int $minZ;
	private int $maxZ;

	public function __construct(ChunkManager $inner, int $chunkX, int $chunkZ){
		$this->inner = $inner;
		$this->minX = $chunkX << 4;
		$this->maxX = $this->minX + 15;
		$this->minZ = $chunkZ << 4;
		$this->maxZ = $this->minZ + 15;
	}

	public function contains(int $x, int $z) : bool{
		return $x >= $this->minX and $x <= $this->maxX and $z >= $this->minZ and $z <= $this->maxZ;
	}

	public function getMinX() : int{ return $this->minX; }
	public function getMaxX() : int{ return $this->maxX; }
	public function getMinZ() : int{ return $this->minZ; }
	public function getMaxZ() : int{ return $this->maxZ; }

	public function getBlockIdAt(int $x, int $y, int $z) : int{
		return $this->inner->getBlockIdAt($x, $y, $z);
	}

	public function setBlockIdAt(int $x, int $y, int $z, int $id){
		if($x >= $this->minX and $x <= $this->maxX and $z >= $this->minZ and $z <= $this->maxZ){
			$this->inner->setBlockIdAt($x, $y, $z, $id);
		}
	}

	public function getBlockDataAt(int $x, int $y, int $z) : int{
		return $this->inner->getBlockDataAt($x, $y, $z);
	}

	public function setBlockDataAt(int $x, int $y, int $z, int $data){
		if($x >= $this->minX and $x <= $this->maxX and $z >= $this->minZ and $z <= $this->maxZ){
			$this->inner->setBlockDataAt($x, $y, $z, $data);
		}
	}

	public function getBlockLightAt(int $x, int $y, int $z) : int{
		return $this->inner->getBlockLightAt($x, $y, $z);
	}

	public function setBlockLightAt(int $x, int $y, int $z, int $level){
		if($x >= $this->minX and $x <= $this->maxX and $z >= $this->minZ and $z <= $this->maxZ){
			$this->inner->setBlockLightAt($x, $y, $z, $level);
		}
	}

	public function getBlockSkyLightAt(int $x, int $y, int $z) : int{
		return $this->inner->getBlockSkyLightAt($x, $y, $z);
	}

	public function setBlockSkyLightAt(int $x, int $y, int $z, int $level){
		if($x >= $this->minX and $x <= $this->maxX and $z >= $this->minZ and $z <= $this->maxZ){
			$this->inner->setBlockSkyLightAt($x, $y, $z, $level);
		}
	}

	public function getChunk(int $chunkX, int $chunkZ){
		return $this->inner->getChunk($chunkX, $chunkZ);
	}

	public function setChunk(int $chunkX, int $chunkZ, Chunk $chunk = null){
		$this->inner->setChunk($chunkX, $chunkZ, $chunk);
	}

	public function getSeed() : int{
		return $this->inner->getSeed();
	}

	public function getWorldHeight() : int{
		return $this->inner->getWorldHeight();
	}

	public function isInWorld(int $x, int $y, int $z) : bool{
		return $this->inner->isInWorld($x, $y, $z);
	}
}
