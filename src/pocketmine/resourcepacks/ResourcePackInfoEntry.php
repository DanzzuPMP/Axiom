<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\resourcepacks;

class ResourcePackInfoEntry{
	protected $packId; 
	protected $version;
	protected $packSize;
	protected $encryptionKey;

	public function __construct(string $packId, string $version, int $packSize = 0, ?string $encryptionKey = null){
		$this->packId = $packId;
		$this->version = $version;
		$this->packSize = $packSize;
		$this->encryptionKey = $encryptionKey;
	}

	public function getPackId() : string{
		return $this->packId;
	}

	public function getVersion() : string{
		return $this->version;
	}

	public function getPackSize() : int{
		return $this->packSize;
	}

	public function getEncryptionKey() : ?string{
		return $this->encryptionKey ?? null;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
