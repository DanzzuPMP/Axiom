<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\event\server;

use pocketmine\command\CommandSender;

class RemoteServerCommandEvent extends ServerCommandEvent{

	public function __construct(CommandSender $sender, string $command){
		parent::__construct($sender, $command);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
