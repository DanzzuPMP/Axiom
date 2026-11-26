<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\event\inventory;

use pocketmine\event\Cancellable;
use pocketmine\event\Event;
use pocketmine\inventory\CraftingRecipe;
use pocketmine\inventory\transaction\CraftingTransaction;
use pocketmine\item\Item;
use pocketmine\Player;

class CraftItemEvent extends Event implements Cancellable{
	private $transaction;
	private $recipe;
	private $repetitions;
	private $inputs;
	private $outputs;

	public function __construct(CraftingTransaction $transaction, CraftingRecipe $recipe, int $repetitions, array $inputs, array $outputs){
		$this->transaction = $transaction;
		$this->recipe = $recipe;
		$this->repetitions = $repetitions;
		$this->inputs = $inputs;
		$this->outputs = $outputs;
	}

	public function getTransaction() : CraftingTransaction{
		return $this->transaction;
	}

	public function getRecipe() : CraftingRecipe{
		return $this->recipe;
	}

	public function getRepetitions() : int{
		return $this->repetitions;
	}

	public function getInputs() : array{
		return $this->inputs;
	}

	public function getOutputs() : array{
		return $this->outputs;
	}

	public function getPlayer() : Player{
		return $this->transaction->getSource();
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
