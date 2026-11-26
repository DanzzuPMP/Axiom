<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol\types;

class CommandOutputMessage{
	public $isInternal;
	public $messageId;
	public $parameters = [];

}

/* Based on PocketMine-MP (LGPL-3.0) */
