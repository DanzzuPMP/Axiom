<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol\types;

use pocketmine\network\mcpe\protocol\PlayerLocationPacket;

enum PlayerLocationType : int{
	use PacketIntEnumTrait;

	case PLAYER_LOCATION_COORDINATES = 0;
	case PLAYER_LOCATION_HIDE = 1;
}

/* Based on PocketMine-MP (LGPL-3.0) */
