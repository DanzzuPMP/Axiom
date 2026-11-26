<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\event\inventory;

use pocketmine\event\Cancellable;
use pocketmine\event\Event;

class InventoryTransactionEvent extends Event implements Cancellable{
	private $transaction;

	public function __construct($transaction){
		$this->transaction = $transaction;
	}

	public function getTransaction() {
		return $this->transaction;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
