<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\nethernet\signaling;

use pocketmine\nethernet\negotiation\Negotiator;
use pocketmine\nethernet\utils\AddressBlockList;

final class SignalingContext{

	public function __construct(
		public readonly Negotiator $negotiator,
		public readonly AddressBlockList $blockList,
		public readonly \Logger $logger
	){}
}
