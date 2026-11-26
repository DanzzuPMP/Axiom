<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\command;

interface CommandMap{

	public function registerAll(string $fallbackPrefix, array $commands);

	public function register(string $fallbackPrefix, Command $command, string $label = null) : bool;

	public function dispatch(CommandSender $sender, string $cmdLine) : bool;

	public function clearCommands();

	public function getCommand(string $name);

}

/* Based on PocketMine-MP (LGPL-3.0) */
