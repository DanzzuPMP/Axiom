<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\nethernet\signaling;

enum SignalType : string{

	case CONNECT_REQUEST = "CONNECTREQUEST";
	case CONNECT_RESPONSE = "CONNECTRESPONSE";
	case CANDIDATE_ADD = "CANDIDATEADD";
	case CONNECT_ERROR = "CONNECTERROR";
}
