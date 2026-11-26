<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\nethernet\server;

enum ServerState{
	case CREATED;
	case RUNNING;
	case STOPPING;
	case STOPPED;
}
