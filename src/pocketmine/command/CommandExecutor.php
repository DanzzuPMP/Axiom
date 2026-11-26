<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\command;

interface CommandExecutor{

	public function onCommand(CommandSender $sender, Command $command, string $label, array $args) : bool;

}

/* Based on PocketMine-MP (LGPL-3.0) */
