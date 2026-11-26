<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\nethernet\utils;

use pocketmine\nethernet\NetherNetException;
use function socket_strerror;

class SocketException extends NetherNetException{

	public static function fromErrno(string $what, int $errno) : self{
		return new self("$what: " . socket_strerror($errno), $errno);
	}
}
