<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\nethernet\signaling;

interface Signaling{

	public function describe() : string;

	public function start(SignalingContext $context) : void;

	public function tick(float $now) : void;

	public function shutdown() : void;
}
