<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\nethernet\negotiation;

enum NegotiationState{

	case GATHERING;

	case ANSWERED;
	case ESTABLISHED;
	case FAILED;

	public function isFinished() : bool{
		return $this === self::ESTABLISHED || $this === self::FAILED;
	}
}
