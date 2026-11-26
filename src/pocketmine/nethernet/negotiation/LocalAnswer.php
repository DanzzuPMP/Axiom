<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\nethernet\negotiation;

final class LocalAnswer{

	public function __construct(
		public readonly string $sdp,
		public readonly string $iceUfrag
	){}
}
