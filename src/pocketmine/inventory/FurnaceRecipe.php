<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\inventory;

use pocketmine\item\Item;

class FurnaceRecipe implements Recipe{

	private $output;

	private $ingredient;

	public function __construct(Item $result, Item $ingredient){
		$this->output = clone $result;
		$this->ingredient = clone $ingredient;
	}

	public function setInput(Item $item){
		$this->ingredient = clone $item;
	}

	public function getInput() : Item{
		return clone $this->ingredient;
	}

	public function getResult() : Item{
		return clone $this->output;
	}

	public function registerToCraftingManager(CraftingManager $manager, ?int $protocol = null) : void{
		$manager->registerFurnaceRecipe($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
