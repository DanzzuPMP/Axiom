<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\nethernet\transport\webrtc;

use function pmmp\webrtc\set_sctp_settings;

final class SctpConfiguration{

	public function __construct(
		public readonly ?int $heartbeatInterval = null,
		public readonly ?int $maxRetransmitAttempts = null,
		public readonly ?int $minRetransmitTimeout = null,
		public readonly ?int $maxRetransmitTimeout = null,
		public readonly ?int $initialRetransmitTimeout = null
	){
		foreach([
			"Heartbeat interval" => $heartbeatInterval,
			"Maximum retransmit attempts" => $maxRetransmitAttempts,
			"Minimum retransmit timeout" => $minRetransmitTimeout,
			"Maximum retransmit timeout" => $maxRetransmitTimeout,
			"Initial retransmit timeout" => $initialRetransmitTimeout
		] as $name => $value){
			if($value !== null && $value < 1){
				throw new \InvalidArgumentException("$name must be positive, got $value");
			}
		}
		if($minRetransmitTimeout !== null && $maxRetransmitTimeout !== null && $minRetransmitTimeout > $maxRetransmitTimeout){
			throw new \InvalidArgumentException("Minimum retransmit timeout ($minRetransmitTimeout) cannot be greater than the maximum ($maxRetransmitTimeout)");
		}
	}

	public function applyGlobally() : void{
		set_sctp_settings(
			$this->heartbeatInterval,
			$this->maxRetransmitAttempts,
			$this->minRetransmitTimeout,
			$this->maxRetransmitTimeout,
			$this->initialRetransmitTimeout
		);
	}
}
