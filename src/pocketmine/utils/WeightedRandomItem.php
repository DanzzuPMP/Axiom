<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\utils;

class WeightedRandomItem{
	public $item = null;

	public $itemWeight = 0;

	public function __construct(int $itemWeight, $item = null){
		$this->itemWeight = $itemWeight;
		$this->item = $item;
	}

	public static function getTotalWeight(array $weightedItems) : int{
		$total = 0;
		foreach($weightedItems as $weightedItem){
			$total += $weightedItem->itemWeight;
		}

		return $total;
	}

	public static function getRandomItem(Random $random, array $items, int $totalWeight) : ?WeightedRandomItem{
		return self::getRandomItemFromCollection($items, $random->nextBoundedInt($totalWeight));
	}

	public static function getRandomItemFromCollection(array $collection, int $weight) : ?WeightedRandomItem{
		foreach($collection as $item){
			$weight -= $item->itemWeight;

			if($weight < 0){
				return $item;
			}
		}

		return null;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
