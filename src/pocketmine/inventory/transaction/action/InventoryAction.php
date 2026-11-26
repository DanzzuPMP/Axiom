<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\inventory\transaction\action;

use pocketmine\inventory\transaction\InventoryTransaction;
use pocketmine\item\Item;
use pocketmine\Player;

abstract class InventoryAction{
	protected $sourceItem;
	protected $targetItem;

	public function __construct(Item $sourceItem, Item $targetItem){
		$this->sourceItem = $sourceItem;
		$this->targetItem = $targetItem;
	}

	public function getSourceItem() : Item{
		return clone $this->sourceItem;
	}

	public function getTargetItem() : Item{
		return clone $this->targetItem;
	}

	abstract public function isValid(Player $source) : bool;

	public function onAddToTransaction(InventoryTransaction $transaction) : void{

	}

	public function onPreExecute(Player $source) : bool{
		return true;
	}

	abstract public function execute(Player $source) : bool;

	abstract public function onExecuteSuccess(Player $source) : void;

	abstract public function onExecuteFail(Player $source) : void;

}

/* Based on PocketMine-MP (LGPL-3.0) */
