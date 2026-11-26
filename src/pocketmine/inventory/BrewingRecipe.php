<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\inventory;

use pocketmine\item\Item;

class BrewingRecipe implements Recipe{

	private $output;

	private $ingredient;

	private $potion;

	public function __construct(Item $result, Item $ingredient, Item $potion){
		$this->output = clone $result;
		$this->ingredient = clone $ingredient;
		$this->potion = clone $potion;
	}

	public function getPotion() : Item{
		return clone $this->potion;
	}

	public function setInput(Item $item) : void{
		$this->ingredient = clone $item;
	}

	public function getInput() : Item{
		return clone $this->ingredient;
	}

	public function getResult() : Item{
		return clone $this->output;
	}

	public function registerToCraftingManager(CraftingManager $manager, ?int $protocol = null) : void{
		$manager->registerBrewingRecipe($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
