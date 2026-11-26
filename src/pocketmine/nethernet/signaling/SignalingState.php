<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\nethernet\signaling;

enum SignalingState{
	case CREATED;
	case STARTED;
	case SHUT_DOWN;

	public function checkCanStart() : void{
		if($this !== self::CREATED){
			throw new \LogicException($this === self::STARTED ? "Signaling transport is already started" : "Signaling transport has been shut down and cannot be restarted");
		}
	}
}
