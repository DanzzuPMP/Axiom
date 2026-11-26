<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\event\server;

use pocketmine\network\SourceInterface;

class NetworkInterfaceEvent extends ServerEvent{
	protected $interface;

	public function __construct(SourceInterface $interface){
		$this->interface = $interface;
	}

	public function getInterface() : SourceInterface{
		return $this->interface;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
