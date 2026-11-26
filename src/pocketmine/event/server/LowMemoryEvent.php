<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\event\server;

use pocketmine\utils\Utils;

class LowMemoryEvent extends ServerEvent{
	private $memory;
	private $memoryLimit;
	private $triggerCount;
	private $global;

	public function __construct(int $memory, int $memoryLimit, bool $isGlobal = false, int $triggerCount = 0){
		$this->memory = $memory;
		$this->memoryLimit = $memoryLimit;
		$this->global = $isGlobal;
		$this->triggerCount = $triggerCount;
	}

	public function getMemory() : int{
		return $this->memory;
	}

	public function getMemoryLimit() : int{
		return $this->memoryLimit;
	}

	public function getTriggerCount() : int{
		return $this->triggerCount;
	}

	public function isGlobal() : bool{
		return $this->global;
	}

	public function getMemoryFreed() : int{
		return $this->getMemory() - ($this->isGlobal() ? Utils::getMemoryUsage(true)[1] : Utils::getMemoryUsage(true)[0]);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
