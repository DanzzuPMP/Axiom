<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol\types;

final class CommandOverload{
	public $chaining;
	public $parameters;

	public function __construct(
		bool $chaining,
		array $parameters
	){
		$this->chaining = $chaining;
		$this->parameters = $parameters;
	}

	public function isChaining() : bool{
		return $this->chaining;
	}

	public function getParameters() : array{
		return $this->parameters;
	}

}

/* Based on PocketMine-MP (LGPL-3.0) */
