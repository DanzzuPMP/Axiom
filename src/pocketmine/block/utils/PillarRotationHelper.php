<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\block\utils;

use pocketmine\math\Vector3;

class PillarRotationHelper{

	public static function getMetaFromFace(int $meta, int $face) : int{
		$faces = [
			Vector3::SIDE_DOWN => 0,
			Vector3::SIDE_NORTH => 0x08,
			Vector3::SIDE_WEST => 0x04
		];

		return ($meta & 0x03) | $faces[$face & ~0x01];
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
