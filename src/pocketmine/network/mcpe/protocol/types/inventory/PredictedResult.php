<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol\types\inventory;

use pocketmine\network\mcpe\protocol\types\PacketIntEnumTrait;

enum PredictedResult : int{
	use PacketIntEnumTrait;

	case FAILURE = 0;
	case SUCCESS = 1;

	public static function fromPacket(int $value) : self{
		return self::tryFrom($value) ?? self::FAILURE;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
