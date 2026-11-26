<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\nethernet\signaling\lan;

use pocketmine\nethernet\negotiation\Negotiation;
use pocketmine\nethernet\signaling\Signal;
use pocketmine\nethernet\signaling\SignalType;
use pocketmine\nethernet\utils\InternetAddress;

final class LanConnection{

	private bool $answerSent = false;

	public function __construct(
		public readonly Negotiation $negotiation,
		public readonly int $peerId,
		public readonly InternetAddress $address,
		public readonly string $connectionId
	){}

	public function takeSignals() : array{
		if($this->negotiation->isFailed()){
			return [Signal::error($this->connectionId, $this->negotiation->getFailureCode())];
		}

		$signals = [];
		if(!$this->answerSent){
			$answer = $this->negotiation->getAnswer();
			if($answer === null){
				
				return [];
			}
			$signals[] = new Signal(SignalType::CONNECT_RESPONSE, $this->connectionId, $answer);
			$this->answerSent = true;
		}
		foreach($this->negotiation->takeLocalCandidates() as $candidate){
			$signals[] = new Signal(SignalType::CANDIDATE_ADD, $this->connectionId, $candidate);
		}

		return $signals;
	}
}
