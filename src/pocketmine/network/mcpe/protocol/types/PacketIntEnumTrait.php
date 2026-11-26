<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol\types;

use InvalidArgumentException;

trait PacketIntEnumTrait{

	public static function fromPacket(int $value) : self{
		$enum = self::tryFrom($value);
		if($enum === null){
			throw new InvalidArgumentException("Invalid raw value $value for " . static::class);
		}

		return $enum;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
