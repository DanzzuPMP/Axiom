<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\item\enchantment;

use SplFixedArray;

class EnchantmentList{

	private $enchantments;

	public function __construct(int $size){
		$this->enchantments = new SplFixedArray($size);
	}

	public function setSlot(int $slot, EnchantmentEntry $entry) : void{
		$this->enchantments[$slot] = $entry;
	}

	public function getSlot(int $slot) : EnchantmentEntry{
		return $this->enchantments[$slot];
	}

	public function getSize() : int{
		return $this->enchantments->getSize();
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
