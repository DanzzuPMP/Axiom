<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol\types;

final class ChainedSubCommandData{
	public $name;
	public $values;

	public function __construct(
		string $name,
		array $values
	){
		$this->name = $name;
		$this->values = $values;
	}

	public function getName() : string{
		 return $this->name;
	}

	public function getValues() : array{
		return $this->values;
	}

}

/* Based on PocketMine-MP (LGPL-3.0) */
