<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\nethernet\negotiation;

use pocketmine\nethernet\protocol\ErrorCode;

interface Negotiation{

	public function getAnswer() : ?string;

	public function isFinished() : bool;

	public function isFailed() : bool;

	public function isClosed() : bool;

	public function getFailureReason() : ?string;

	public function getFailureCode() : ErrorCode;

	public function addRemoteCandidate(string $candidate) : void;

	public function takeLocalCandidates() : array;

	public function fail(string $reason, ErrorCode $code = ErrorCode::GENERIC_FAILURE) : void;

	public function close() : void;
}
