<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\item\enchantment;

class EnchantmentEntry{

	private $enchantments;
	private $cost;
	private $randomName;

	public function __construct(array $enchantments, int $cost, string $randomName){
		$this->enchantments = $enchantments;
		$this->cost = $cost;
		$this->randomName = $randomName;
	}

	public function getEnchantments() : array{
		return $this->enchantments;
	}

	public function getCost() : int{
		return $this->cost;
	}

	public function getRandomName() : string{
		return $this->randomName;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
