<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\inventory;

use pocketmine\item\Item;
use pocketmine\level\Level;
use pocketmine\math\Vector3;
use pocketmine\Player;

interface Inventory{
	public const MAX_STACK = 64;

	public function getSize() : int;

	public function getMaxStackSize() : int;

	public function setMaxStackSize(int $size) : void;

	public function getName() : string;

	public function getTitle() : string;

	public function getItem(int $index) : Item;

	public function setItem(int $index, Item $item, bool $send = true) : bool;

	public function addItem(Item ...$slots) : array;

	public function canAddItem(Item $item) : bool;

	public function removeItem(Item ...$slots) : array;

	public function getContents(bool $includeEmpty = false) : array;

	public function setContents(array $items, bool $send = true) : void;

	public function dropContents(Level $level, Vector3 $position) : void;

	public function sendContents($target) : void;

	public function sendSlot(int $index, $target) : void;

	public function contains(Item $item) : bool;

	public function all(Item $item) : array;

	public function first(Item $item, bool $exact = false) : int;

	public function firstEmpty() : int;

	public function isSlotEmpty(int $index) : bool;

	public function remove(Item $item) : void;

	public function clear(int $index, bool $send = true) : bool;

	public function clearAll(bool $send = true) : void;

	public function getViewers() : array;

	public function onOpen(Player $who) : void;

	public function open(Player $who) : bool;

	public function close(Player $who) : void;

	public function onClose(Player $who) : void;

	public function onSlotChange(int $index, Item $before, bool $send) : void;

	public function slotExists(int $slot) : bool;

	public function getEventProcessor() : ?InventoryEventProcessor;

	public function setEventProcessor(?InventoryEventProcessor $eventProcessor) : void;
}

/* Based on PocketMine-MP (LGPL-3.0) */
