<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\nethernet\session;

enum SessionState{
	case CONNECTED;
	case DISCONNECT_PENDING;
	case DISCONNECTED;
}
