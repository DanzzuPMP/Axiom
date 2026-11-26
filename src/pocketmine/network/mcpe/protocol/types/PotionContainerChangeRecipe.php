<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol\types;

class PotionContainerChangeRecipe{
	private $inputItemId;
	private $ingredientItemId;
	private $outputItemId;

	public function __construct(int $inputItemId, int $ingredientItemId, int $outputItemId){
		$this->inputItemId = $inputItemId;
		$this->ingredientItemId = $ingredientItemId;
		$this->outputItemId = $outputItemId;
	}

	public function getInputItemId() : int{
		return $this->inputItemId;
	}

	public function getIngredientItemId() : int{
		return $this->ingredientItemId;
	}

	public function getOutputItemId() : int{
		return $this->outputItemId;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
