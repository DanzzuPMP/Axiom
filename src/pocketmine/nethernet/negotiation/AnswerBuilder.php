<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\nethernet\negotiation;

use pocketmine\nethernet\identity\IdentityException;
use pocketmine\nethernet\identity\IdentityProvider;
use pocketmine\nethernet\protocol\ErrorCode;
use pocketmine\nethernet\sdp\SdpException;
use pocketmine\nethernet\sdp\SessionDescription;

final class AnswerBuilder{

	public function __construct(
		private readonly IdentityProvider $identityProvider,
		private readonly ?array $advertisedAddresses = null
	){}

	public function build(string $localDescription, CandidateMode $candidateMode) : LocalAnswer{
		$answer = SessionDescription::parse($localDescription);
		$ufrag = $answer->getMediaAttributeValues("ice-ufrag")[0] ?? null;
		if($ufrag === null){
			throw new SdpException("Local description has no ice-ufrag");
		}

		
		if($candidateMode === CandidateMode::TRICKLE){
			$answer = $answer->withoutCandidates();
		}elseif($this->advertisedAddresses !== null){
			
			$answer = $answer
				->withCandidates(IceCandidateFormatter::advertise($answer->getMediaAttributeValues("candidate"), $this->advertisedAddresses))
				->withoutConnectionAddress();
		}
		if($candidateMode === CandidateMode::BUNDLED && $answer->countCandidates() === 0){
			throw new NegotiationException("No local candidates to answer with", ErrorCode::ICE);
		}

		$assertion = $this->identityProvider->issue($answer->getFingerprint());
		$finalAnswer = $answer->withIdentity($assertion->encode())->toString();

		if(\pocketmine\network\NetworkDebugger::isEnabled()){
			$candList = $answer->getMediaAttributeValues("candidate");
			\pocketmine\network\NetworkDebugger::log("NETHERNET-SDP", "Built SDP Answer with " . count($candList) . " candidate(s): " . implode("; ", $candList));
		}

		return new LocalAnswer($finalAnswer, $ufrag);
	}
}
