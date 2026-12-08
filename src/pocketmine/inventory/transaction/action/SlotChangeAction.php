<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\inventory\transaction\action;

use pocketmine\event\inventory\InventoryClickEvent;
use pocketmine\inventory\ContainerInventory;
use pocketmine\inventory\Inventory;
use pocketmine\inventory\transaction\InventoryTransaction;
use pocketmine\item\Item;
use pocketmine\Player;
use function spl_object_hash;

class SlotChangeAction extends InventoryAction{

	protected $inventory;
	private $inventorySlot;

	public function __construct(Inventory $inventory, int $inventorySlot, Item $sourceItem, Item $targetItem){
		parent::__construct($sourceItem, $targetItem);
		$this->inventory = $inventory;
		$this->inventorySlot = $inventorySlot;
	}

	public function getInventory() : Inventory{
		return $this->inventory;
	}

	public function getSlot() : int{
		return $this->inventorySlot;
	}

	public function isValid(Player $source) : bool{
		if($this->inventory instanceof ContainerInventory && !$this->inventory->isAccessibleBy($source)){
			return false;
		}
		return (
			$this->inventory->slotExists($this->inventorySlot) and
			$this->inventory->getItem($this->inventorySlot)->equalsExact($this->sourceItem)
		);
	}

  public function onPreExecute(Player $source) : bool{
    $ev = new InventoryClickEvent($this->inventory, $source, $this->inventorySlot, $this->sourceItem);
		$ev->call();
    return !$ev->isCancelled();
	}

	public function onAddToTransaction(InventoryTransaction $transaction) : void{
		$transaction->addInventory($this->inventory);
	}

	public function execute(Player $source) : bool{
		return $this->inventory->setItem($this->inventorySlot, $this->targetItem, false);
	}

	public function onExecuteSuccess(Player $source) : void{
		$viewers = $this->inventory->getViewers();
		unset($viewers[spl_object_hash($source)]);
		$this->inventory->sendSlot($this->inventorySlot, $viewers);
	}

	public function onExecuteFail(Player $source) : void{
		$this->inventory->sendSlot($this->inventorySlot, $source);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
