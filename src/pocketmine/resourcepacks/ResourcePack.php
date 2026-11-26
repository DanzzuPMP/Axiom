<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\resourcepacks;

use InvalidArgumentException;

interface ResourcePack{

	public function getPath() : string;

	public function getPackName() : string;

	public function getPackId() : string;

	public function getPackSize() : int;

	public function getPackVersion() : string;

	public function getSha256() : string;

	public function getPackChunk(int $start, int $length) : string;

	public function getEncryptionKey() : ?string;

	public function setEncryptionKey(string $key);
}

/* Based on PocketMine-MP (LGPL-3.0) */
