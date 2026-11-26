<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\nethernet\signaling\lan\packet;

enum PacketType : int{

	case REQUEST = 0;
	case RESPONSE = 1;
	case MESSAGE = 2;
}
