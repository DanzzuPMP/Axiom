<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\plugin;

abstract class PluginLoadOrder{
	
	public const STARTUP = 0;

	
	public const POSTWORLD = 1;
}

/* Based on PocketMine-MP (LGPL-3.0) */
