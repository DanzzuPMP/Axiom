<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\item\enchantment;

class EnchantmentInstance{
	private $enchantment;
	private $level;

	public function __construct(Enchantment $enchantment, int $level = 1){
		$this->enchantment = $enchantment;
		$this->level = $level;
	}

	public function getType() : Enchantment{
		return $this->enchantment;
	}

	public function getId() : int{
		return $this->enchantment->getId();
	}

	public function getLevel() : int{
		return $this->level;
	}

	public function setLevel(int $level){
		$this->level = $level;

		return $this;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
