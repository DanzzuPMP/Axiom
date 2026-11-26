<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol\types;

class CommandData{
	public $commandName;
	public $commandDescription;
	public $flags;
	public $permission;
	public $aliases;
	public $overloads = [];
    public $chainedSubCommandData = [];

}

/* Based on PocketMine-MP (LGPL-3.0) */
