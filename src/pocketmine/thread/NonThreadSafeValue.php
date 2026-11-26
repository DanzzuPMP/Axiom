<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\thread;

use pmmp\thread\ThreadSafe;
use function get_debug_type;
use function igbinary_serialize;
use function igbinary_unserialize;
use InvalidArgumentException;

final class NonThreadSafeValue extends ThreadSafe{
	private string $variable;

	public function __construct(
		mixed $variable
	){
		$this->variable = igbinary_serialize($variable) ?? throw new InvalidArgumentException("Cannot serialize variable of type " . get_debug_type($variable));
	}

	public function deserialize() : mixed{
		return igbinary_unserialize($this->variable);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
