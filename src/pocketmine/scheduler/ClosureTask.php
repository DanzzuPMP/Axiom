<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\scheduler;

use Closure;
use pocketmine\utils\Utils;

class ClosureTask extends Task{

	private $closure;

	public function __construct(Closure $closure){
		Utils::validateCallableSignature(function(int $currentTick) : void{}, $closure);
		$this->closure = $closure;
	}

	public function getName() : string{
		return Utils::getNiceClosureName($this->closure);
	}

	public function onRun(int $currentTick){
		($this->closure)($currentTick);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
