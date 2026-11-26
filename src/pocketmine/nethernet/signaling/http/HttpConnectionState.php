<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\nethernet\signaling\http;

enum HttpConnectionState{
	case SNIFFING;
	case TLS_HANDSHAKE;
	case READING_HEAD;
	case READING_HEAD_TO_REDIRECT;
	case READING_BODY;
	case NEGOTIATING;
	case WRITING;
	case DONE;

	public function isAwaitingRequest() : bool{
		return match($this){
			self::SNIFFING, self::TLS_HANDSHAKE, self::READING_HEAD, self::READING_HEAD_TO_REDIRECT, self::READING_BODY => true,
			self::NEGOTIATING, self::WRITING, self::DONE => false
		};
	}
}
