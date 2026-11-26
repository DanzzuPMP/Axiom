<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol\types;

use InvalidArgumentException;

class CommandEnumConstraint{
	private $enum;
	private $valueOffset;
	private $constraints; 

	public function __construct(CommandEnum $enum, int $valueOffset, array $constraints){
		(static function(int ...$_){})(...$constraints);
		if(!isset($enum->enumValues[$valueOffset])){
			throw new InvalidArgumentException("Invalid enum value offset $valueOffset");
		}
		$this->enum = $enum;
		$this->valueOffset = $valueOffset;
		$this->constraints = $constraints;
	}

	public function getEnum() : CommandEnum{
		return $this->enum;
	}

	public function getValueOffset() : int{
		return $this->valueOffset;
	}

	public function getAffectedValue() : string{
		return $this->enum->enumValues[$this->valueOffset];
	}

	public function getConstraints() : array{
		return $this->constraints;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
