<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\thread;

use pmmp\thread\ThreadSafe;
use Closure;

final class ThreadSafeClosure extends ThreadSafe{
	private Closure $closure;

	public function __construct(Closure $closure, $object = null){
		$closure = Closure::bind($closure, $object === null ? $this : $object);
		$this->closure = $closure;
	}

	public function getClosure(): Closure{
		return $this->closure;
	}

	public function execute(array $args = []): void{
		call_user_func_array($this->closure, $args);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
