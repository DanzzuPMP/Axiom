<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\nethernet\negotiation;

enum CandidateMode{

	case BUNDLED;

	case TRICKLE;
}
