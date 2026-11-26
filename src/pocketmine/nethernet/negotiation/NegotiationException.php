<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\nethernet\negotiation;

use pocketmine\nethernet\NetherNetException;
use pocketmine\nethernet\protocol\ErrorCode;

class NegotiationException extends NetherNetException{

	public function __construct(
		string $message,
		private readonly ErrorCode $errorCode = ErrorCode::GENERIC_FAILURE,
		?\Throwable $previous = null
	){
		parent::__construct($message, 0, $previous);
	}

	public function getErrorCode() : ErrorCode{ return $this->errorCode; }
}
