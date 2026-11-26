<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\nethernet\transport;

use pocketmine\nethernet\utils\InternetAddress;

interface PeerTransport{

	public function setRemoteOffer(string $sdp) : void;

	public function getLocalDescription() : ?string;

	public function isGatheringComplete() : bool;

	public function addRemoteCandidate(string $candidate) : void;

	public function pollLocalCandidates() : array;

	public function pollChannels() : array;

	public function getState() : TransportState;

	public function hasLostConnectivity() : bool;

	public function getRemoteAddress() : ?InternetAddress;

	public function getRoundTripTime() : ?int;

	public function getBytesSent() : int;

	public function getBytesReceived() : int;

	public function close() : void;
}
