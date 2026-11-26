<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\event\inventory;

use pocketmine\event\block\BlockEvent;
use pocketmine\event\Cancellable;
use pocketmine\item\Item;
use pocketmine\tile\Furnace;

class FurnaceBurnEvent extends BlockEvent implements Cancellable{
	private $furnace;
	private $fuel;
	private $burnTime;
	private $burning = true;

	public function __construct(Furnace $furnace, Item $fuel, int $burnTime){
		parent::__construct($furnace->getBlock());
		$this->fuel = $fuel;
		$this->burnTime = $burnTime;
		$this->furnace = $furnace;
	}

	public function getFurnace() : Furnace{
		return $this->furnace;
	}

	public function getFuel() : Item{
		return $this->fuel;
	}

	public function getBurnTime() : int{
		return $this->burnTime;
	}

	public function setBurnTime(int $burnTime) : void{
		$this->burnTime = $burnTime;
	}

	public function isBurning() : bool{
		return $this->burning;
	}

	public function setBurning(bool $burning) : void{
		$this->burning = $burning;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
