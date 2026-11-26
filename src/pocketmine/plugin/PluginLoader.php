<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\plugin;

interface PluginLoader{

	public function canLoadPlugin(string $path) : bool;

	public function loadPlugin(string $file) : void;

	public function getPluginDescription(string $file) : ?PluginDescription;

	public function getAccessProtocol() : string;
}

/* Based on PocketMine-MP (LGPL-3.0) */
