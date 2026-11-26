<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol\types;

use pocketmine\nbt\tag\CompoundTag;

final class ItemComponentPacketEntry{

	private $name;
	private $componentNbt;

	public function __construct(string $name, CompoundTag $componentNbt){
		$this->name = $name;
		$this->componentNbt = $componentNbt;
	}

	public function getName() : string{ return $this->name; }

	public function getComponentNbt() : CompoundTag{ return $this->componentNbt; }
}

/* Based on PocketMine-MP (LGPL-3.0) */
