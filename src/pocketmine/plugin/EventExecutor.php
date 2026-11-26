<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\plugin;

use pocketmine\event\Event;
use pocketmine\event\Listener;

interface EventExecutor{

	public function execute(Listener $listener, Event $event);
}

/* Based on PocketMine-MP (LGPL-3.0) */
