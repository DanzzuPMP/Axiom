<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\level\format\io;

use pocketmine\level\format\Chunk;
use pocketmine\level\format\io\exception\CorruptedChunkException;
use pocketmine\level\format\io\exception\UnsupportedChunkFormatException;
use pocketmine\math\Vector3;

interface LevelProvider{

	public function __construct(string $path);

	public static function getProviderName() : string;

	public function getWorldHeight() : int;

	public function getPath() : string;

	public static function isValid(string $path) : bool;

	public static function generate(string $path, string $name, int $seed, string $generator, array $options = []);

	public function getGenerator() : string;

	public function getGeneratorOptions() : array;

	public function saveChunk(Chunk $chunk) : void;

	public function loadChunk(int $chunkX, int $chunkZ) : ?Chunk;

	public function getName() : string;

	public function getTime() : int;

	public function setTime(int $value);

	public function getSeed() : int;

	public function setSeed(int $value);

	public function getSpawn() : Vector3;

	public function setSpawn(Vector3 $pos);

	public function getDifficulty() : int;

	public function setDifficulty(int $difficulty);

	public function doGarbageCollection();

	public function close();

}

/* Based on PocketMine-MP (LGPL-3.0) */
