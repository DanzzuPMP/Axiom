<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

namespace pocketmine\inventory;

use pocketmine\network\mcpe\protocol\types\WindowTypes;
use pocketmine\tile\Dropper;

class DropperInventory extends ContainerInventory{
	public function __construct(Dropper $tile){
		parent::__construct($tile);
	}

	public function getName() : string{
		return "Dropper";
	}

	public function getDefaultSize() : int{
		return 9;
	}

	public function getNetworkType() : int{
		return WindowTypes::DROPPER;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
