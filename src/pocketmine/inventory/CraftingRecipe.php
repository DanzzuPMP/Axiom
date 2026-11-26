<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\inventory;

use pocketmine\item\Item;

interface CraftingRecipe extends Recipe{
	public function getIngredientList() : array;

	public function getResultsFor(CraftingGrid $grid) : array;

	public function matchesCraftingGrid(CraftingGrid $grid) : bool;
}

/* Based on PocketMine-MP (LGPL-3.0) */
