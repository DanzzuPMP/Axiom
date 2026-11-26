<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol\types\inventory;

use pocketmine\network\mcpe\protocol\types\PacketIntEnumTrait;

enum HandSlot : int{
	use PacketIntEnumTrait;

	case MAINHAND = 0;
	case OFFHAND = 1;

	public static function fromPacket(int $value) : self{
		return self::tryFrom($value) ?? self::MAINHAND;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
