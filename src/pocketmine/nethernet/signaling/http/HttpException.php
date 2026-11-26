<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\nethernet\signaling\http;

use pocketmine\nethernet\signaling\SignalingException;

class HttpException extends SignalingException{

	public function __construct(
		private readonly HttpStatus $status,
		string $message
	){
		parent::__construct($message);
	}

	public function getStatus() : HttpStatus{ return $this->status; }
}
