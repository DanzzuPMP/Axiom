<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol\types\inventory;

use pocketmine\network\mcpe\protocol\types\PacketIntEnumTrait;

enum TriggerType : int{
	use PacketIntEnumTrait;

	case UNKNOWN = 0;
	case PLAYER_INPUT = 1;
	case SIMULATION_TICK = 2;

	public static function fromPacket(int $value) : self{
		return self::tryFrom($value) ?? self::UNKNOWN;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
