<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\plugin;

use pocketmine\command\CommandExecutor;
use pocketmine\scheduler\TaskScheduler;
use pocketmine\Server;
use pocketmine\utils\Config;
use SplFileInfo;

interface Plugin extends CommandExecutor{

	public function __construct(PluginLoader $loader, Server $server, PluginDescription $description, string $dataFolder, string $file);

	public function onLoad();

	public function onEnable();

	public function isEnabled() : bool;

	public function setEnabled(bool $enabled = true) : void;

	public function onDisable();

	public function isDisabled() : bool;

	public function getDataFolder() : string;

	public function getDescription() : PluginDescription;

	public function getResource(string $filename);

	public function saveResource(string $filename, bool $replace = false) : bool;

	public function getResources() : array;

	public function getConfig() : Config;

	public function saveConfig();

	public function saveDefaultConfig() : bool;

	public function reloadConfig();

	public function getServer() : Server;

	public function getName() : string;

	public function getLogger() : PluginLogger;

	public function getPluginLoader();

	public function getScheduler() : TaskScheduler;

}

/* Based on PocketMine-MP (LGPL-3.0) */
