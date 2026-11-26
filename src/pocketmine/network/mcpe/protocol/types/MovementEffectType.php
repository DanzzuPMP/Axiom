<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol\types;

enum MovementEffectType : int{
	use PacketIntEnumTrait;

	case INVALID = -1;
	case GLIDE_BOOST = 0;
}

/* Based on PocketMine-MP (LGPL-3.0) */
