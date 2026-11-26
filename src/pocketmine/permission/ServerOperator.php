<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\permission;

interface ServerOperator{
	public function isOp() : bool;

	public function setOp(bool $value);
}

/* Based on PocketMine-MP (LGPL-3.0) */
