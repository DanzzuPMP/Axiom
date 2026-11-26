<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\event\plugin;

use pocketmine\event\Event;
use pocketmine\plugin\Plugin;

abstract class PluginEvent extends Event{
	private $plugin;

	public function __construct(Plugin $plugin){
		$this->plugin = $plugin;
	}

	public function getPlugin() : Plugin{
		return $this->plugin;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
