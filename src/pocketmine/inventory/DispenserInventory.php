<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

namespace pocketmine\inventory;

use pocketmine\network\mcpe\protocol\types\WindowTypes;
use pocketmine\tile\Dispenser;

class DispenserInventory extends ContainerInventory{
	public function __construct(Dispenser $tile){
		parent::__construct($tile);
	}

	public function getName() : string{
		return "Dispenser";
	}

	public function getDefaultSize() : int{
		return 9;
	}

	public function getNetworkType() : int{
		return WindowTypes::DISPENSER;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
