<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\nethernet\session;

use pocketmine\nethernet\protocol\Reliability;

final class ReceivedMessage{

	public function __construct(
		public readonly Reliability $reliability,
		public readonly string $payload
	){}
}
