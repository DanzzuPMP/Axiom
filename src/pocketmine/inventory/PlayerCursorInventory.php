<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\inventory;

use BadMethodCallException;
use pocketmine\Player;

class PlayerCursorInventory extends BaseInventory{
	protected $holder;

	public function __construct(Player $holder){
		$this->holder = $holder;
		parent::__construct();
	}

	public function getName() : string{
		return "Cursor";
	}

	public function getDefaultSize() : int{
		return 1;
	}

	public function setSize(int $size){
		throw new BadMethodCallException("Cursor can only carry one item at a time");
	}

	public function getHolder(){
		return $this->holder;
	}

	public function sendContents($target) : void{
		
		
		//not work the way it's intended to. Even if it did, it would be necessary to send all 51 slots just to update
		
		
		$this->sendSlot(0, $target);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
