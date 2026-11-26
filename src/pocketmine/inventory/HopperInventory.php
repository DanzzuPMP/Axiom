<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\inventory;

use pocketmine\network\mcpe\protocol\types\WindowTypes;
use pocketmine\tile\Hopper;

class HopperInventory extends ContainerInventory{
	protected $holder;

	public function __construct(Hopper $tile){
		parent::__construct($tile);
	}

	public function getNetworkType() : int{
		return WindowTypes::HOPPER;
	}

	public function getName() : string{
		return "Hopper";
	}

	public function getDefaultSize() : int{
		return 5;
	}

	public function getHolder(){
		return $this->holder;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
