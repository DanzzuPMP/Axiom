<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\scheduler;

use pocketmine\plugin\Plugin;

abstract class PluginTask extends Task{
	protected $owner;

	public function __construct(Plugin $owner){
		$this->owner = $owner;
	}

	public final function getOwner() : Plugin{
		return $this->owner;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
