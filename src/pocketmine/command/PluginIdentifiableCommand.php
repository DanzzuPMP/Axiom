<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\command;

use pocketmine\plugin\Plugin;

interface PluginIdentifiableCommand{

	public function getPlugin() : Plugin;
}

/* Based on PocketMine-MP (LGPL-3.0) */
