<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\scheduler;

use pocketmine\utils\Utils;

#[\AllowDynamicProperties]
abstract class Task{

	private $taskHandler = null;

	final public function getHandler(){
		return $this->taskHandler;
	}

	final public function getTaskId() : int{
		if($this->taskHandler !== null){
			return $this->taskHandler->getTaskId();
		}

		return -1;
	}

	public function getName() : string{
		return Utils::getNiceClassName($this);
	}

	final public function setHandler(TaskHandler $taskHandler = null){
		if($this->taskHandler === null or $taskHandler === null){
			$this->taskHandler = $taskHandler;
		}
	}

	abstract public function onRun(int $currentTick);

	public function onCancel(){

	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
