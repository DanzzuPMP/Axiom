<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\inventory;

use pocketmine\item\Item;
use pocketmine\network\mcpe\protocol\types\WindowTypes;
use pocketmine\tile\BrewingStand;

class BrewingInventory extends ContainerInventory{
	public const SLOT_INGREDIENT = 0;
	public const SLOT_LEFT = 1;
	public const SLOT_MIDDLE = 2;
	public const SLOT_RIGHT = 3;
	public const SLOT_FUEL = 4;

	protected $holder;

	public function __construct(BrewingStand $holder){
		parent::__construct($holder);
	}

	public function getNetworkType() : int{
		return WindowTypes::BREWING_STAND;
	}

	public function getName() : string{
		return "Brewing";
	}

	public function getDefaultSize() : int{
		return 5; 
	}

	public function getHolder(){
		return $this->holder;
	}

	public function getIngredient() : Item{
		return $this->getItem(self::SLOT_INGREDIENT);
	}

	public function setIngredient(Item $item) : void{
		$this->setItem(self::SLOT_INGREDIENT, $item, true);
	}

	public function getPotions() : array{
		$return = [];
		for($i = 1; $i <= 3; $i++){
			$return[] = $this->getItem($i);
		}

		return $return;
	}

	public function getFuel() : Item{
		return $this->getItem(self::SLOT_FUEL);
	}

	public function setFuel(Item $fuel) : void{
		$this->setItem(self::SLOT_FUEL, $fuel);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
