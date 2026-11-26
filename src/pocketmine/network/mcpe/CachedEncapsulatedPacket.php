<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe;

use raklib\protocol\EncapsulatedPacket;

class CachedEncapsulatedPacket extends EncapsulatedPacket{
	private $internalData = null;

	public function toInternalBinary() : string{
		return $this->internalData ?? ($this->internalData = parent::toInternalBinary());
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
