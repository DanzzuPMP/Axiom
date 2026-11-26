<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\nethernet\transport;

enum TransportState{
	case CONNECTING;
	case CONNECTED;
	case DISCONNECTED;
	case FAILED;
	case CLOSED;

	public function isBroken() : bool{
		return $this === self::FAILED || $this === self::CLOSED;
	}
}
