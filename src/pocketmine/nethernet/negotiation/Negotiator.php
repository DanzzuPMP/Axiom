<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\nethernet\negotiation;

interface Negotiator{

	public function beginNegotiation(string $offerSdp, string $networkId, CandidateMode $candidateMode = CandidateMode::BUNDLED, ?string $peerAddress = null) : Negotiation;

	public function tick(float $now) : void;

	public function takeEstablished() : array;

	public function takeFloodingAddresses() : array;

	public function shutdown() : void;
}
