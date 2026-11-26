<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\scheduler;

use function call_user_func_array;

class CallbackTask extends Task{
	protected $callable;

	protected $args;

	public function __construct(callable $callable, array $args = []){
		$this->callable = $callable;
		$this->args = $args;
		$this->args[] = $this;
	}

	public function getCallable() : callable{
		return $this->callable;
	}

	public function onRun(int $currentTick){
		call_user_func_array($this->callable, $this->args);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
