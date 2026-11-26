<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\event\server;

use pocketmine\network\SourceInterface;
use Throwable;

class NetworkInterfaceCrashEvent extends NetworkInterfaceEvent{
	private $exception;

	public function __construct(SourceInterface $interface, Throwable $throwable){
		parent::__construct($interface);
		$this->exception = $throwable;
	}

	public function getCrashInformation() : Throwable{
		return $this->exception;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
