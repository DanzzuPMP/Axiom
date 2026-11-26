<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\nethernet\signaling;

interface SignalingRegistry{

	public function addSignaling(Signaling $signaling, bool $optional = false) : void;
}
