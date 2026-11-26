<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\inventory;

use InvalidArgumentException;
use pocketmine\item\Item;
use function array_map;
use function count;

class ShapelessRecipe implements CraftingRecipe{
	private $ingredients = [];
	private $results;

	private $priority;

	public function __construct(array $ingredients, array $results, int $priority = 50){
		foreach($ingredients as $item){
			
			$this->addIngredient($item);
		}

		$this->results = array_map(function(Item $item) : Item{ return clone $item; }, $results);

		$this->priority = $priority;
	}

	public function getResults() : array{
		return array_map(function(Item $item) : Item{ return clone $item; }, $this->results);
	}

	public function getResultsFor(CraftingGrid $grid) : array{
		return $this->getResults();
	}

	public function addIngredient(Item $item) : ShapelessRecipe{
		if(count($this->ingredients) + $item->getCount() > 9){
			throw new InvalidArgumentException("Shapeless recipes cannot have more than 9 ingredients");
		}

		while($item->getCount() > 0){
			$this->ingredients[] = $item->pop();
		}

		return $this;
	}

	public function removeIngredient(Item $item){
		foreach($this->ingredients as $index => $ingredient){
			if($item->getCount() <= 0){
				break;
			}
			if($ingredient->equals($item, !$item->hasAnyDamageValue(), $item->hasCompoundTag())){
				unset($this->ingredients[$index]);
				$item->pop();
			}
		}

		return $this;
	}

	public function getIngredientList() : array{
		return array_map(function(Item $item) : Item{ return clone $item; }, $this->ingredients);
	}

	public function getIngredientCount() : int{
		$count = 0;
		foreach($this->ingredients as $ingredient){
			$count += $ingredient->getCount();
		}

		return $count;
	}

	public function registerToCraftingManager(CraftingManager $manager, ?int $protocol = null) : void{
		$manager->registerShapelessRecipe($this, $protocol);
	}

	public function matchesCraftingGrid(CraftingGrid $grid) : bool{
		//don't pack the ingredients - shapeless recipes require that each ingredient be in a separate slot
		$input = $grid->getContents();

		foreach($this->ingredients as $needItem){
			foreach($input as $j => $haveItem){
				if($haveItem->equals($needItem, !$needItem->hasAnyDamageValue(), $needItem->hasCompoundTag()) and $haveItem->getCount() >= $needItem->getCount()){
					unset($input[$j]);
					continue 2;
				}
			}

			return false; 
		}

		return empty($input); 
	}

	public function setPriority(int $priority) : ShapelessRecipe{
		$this->priority = $priority;
		return $this;
	}

	public function getPriority() : int{
		return $this->priority;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
