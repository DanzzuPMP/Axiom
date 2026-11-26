<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol\types;

use pocketmine\network\mcpe\protocol\AvailableCommandsPacket;

final class ChainedSubCommandValue{
	public $name;
	public $type;

	public function __construct(
		string $name,
		int $type
	){
		$this->name = $name;
		$this->type = $type;
	}

	public function getName() : string{
		return $this->name;
	}

	public function getType() : int{
		return $this->type;
	}

}

/* Based on PocketMine-MP (LGPL-3.0) */
