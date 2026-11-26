<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol\types;

use pocketmine\nbt\tag\CompoundTag;

final class BlockPaletteEntry{

	private $name;
	private $states;

	public function __construct(string $name, CompoundTag $states){
		$this->name = $name;
		$this->states = $states;
	}

	public function getName() : string{ return $this->name; }

	public function getStates() : CompoundTag{ return $this->states; }
}

/* Based on PocketMine-MP (LGPL-3.0) */
