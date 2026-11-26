<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

namespace pocketmine\level\generator;

use pocketmine\block\Block;
use pocketmine\level\format\Chunk;
use pocketmine\math\Vector3;

class VoidGenerator extends Generator{
	private $chunk;
	private $emptyChunk = null;

	public function getSettings() : array{
		return [];
	}

	public function getName() : string{
		return "void";
	}

	public function __construct(array $settings = []){

	}

	public function generateChunk(int $chunkX, int $chunkZ) : void{
		if($this->emptyChunk === null){
			$this->chunk = clone $this->level->getChunk($chunkX, $chunkZ);
			$this->chunk->setGenerated();

			for($Z = 0; $Z < 16; ++$Z){
				for($X = 0; $X < 16; ++$X){
					$this->chunk->setBiomeId($X, $Z, 1);
					for($y = 0; $y < 128; ++$y){
						$this->chunk->setBlockId($X, $y, $Z, Block::AIR);
					}
				}
			}

			$spawn = $this->getSpawn();
			if($spawn->getX() >> 4 === $chunkX and $spawn->getZ() >> 4 === $chunkZ){
				$this->chunk->setBlockId(0, 64, 0, Block::GRASS);
			}else{
				$this->emptyChunk = clone $this->chunk;
			}
		}else{
			$this->chunk = clone $this->emptyChunk;
		}

		$chunk = clone $this->chunk;
		$chunk->setX($chunkX);
		$chunk->setZ($chunkZ);
		$this->level->setChunk($chunkX, $chunkZ, $chunk);
	}

	public function populateChunk(int $chunkX, int $chunkZ) : void{

	}

	public function getSpawn() : Vector3{
		return new Vector3(128, 72, 128);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
