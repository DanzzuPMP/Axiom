<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\inventory\transaction\action;

use pocketmine\event\player\PlayerDropItemEvent;
use pocketmine\item\Item;
use pocketmine\item\ItemFactory;
use pocketmine\Player;

class DropItemAction extends InventoryAction{

	public function __construct(Item $targetItem){
		parent::__construct(ItemFactory::get(Item::AIR, 0, 0), $targetItem);
	}

	public function isValid(Player $source) : bool{
		return !$this->targetItem->isNull();
	}

	public function onPreExecute(Player $source) : bool{
		$ev = new PlayerDropItemEvent($source, $this->targetItem);
		$ev->call();
    return !$ev->isCancelled();
	}

	public function execute(Player $source) : bool{
		return $source->dropItem($this->targetItem);
	}

	public function onExecuteSuccess(Player $source) : void{

	}

	public function onExecuteFail(Player $source) : void{

	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
