<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\nethernet\server;

use pocketmine\nethernet\identity\AssertionIdentityVerifier;
use pocketmine\nethernet\identity\IdentityProvider;
use pocketmine\nethernet\negotiation\TransportNegotiator;
use pocketmine\nethernet\transport\ConnectionBudgetConfiguration;
use pocketmine\nethernet\transport\PeerTransportFactory;
use pocketmine\nethernet\transport\webrtc\WebRtcTransportFactory;
use pocketmine\nethernet\utils\InternetAddress;

final class ServerConfiguration{

	public const DEFAULT_GATHERING_TIMEOUT = 15.0;
	public const DEFAULT_CHANNEL_TIMEOUT = 90.0;

	public function __construct(
		public readonly IdentityProvider $identityProvider,
		public readonly \Logger $logger,
		public readonly AssertionIdentityVerifier $identityVerifier = new AssertionIdentityVerifier(),
		public readonly PeerTransportFactory $transportFactory = new WebRtcTransportFactory(),
		public readonly ConnectionBudgetConfiguration $budget = new ConnectionBudgetConfiguration(),
		public readonly float $gatheringTimeout = self::DEFAULT_GATHERING_TIMEOUT,
		public readonly float $channelTimeout = self::DEFAULT_CHANNEL_TIMEOUT,
		public readonly int $maxRemoteCandidates = TransportNegotiator::DEFAULT_MAX_REMOTE_CANDIDATES,
		public readonly ?int $maxNegotiations = TransportNegotiator::DEFAULT_MAX_NEGOTIATIONS,
		public readonly ?int $maxNegotiationsPerAddress = TransportNegotiator::DEFAULT_MAX_NEGOTIATIONS_PER_ADDRESS,
		public readonly ?array $advertisedAddresses = null
	){
		if($maxRemoteCandidates < 1){
			throw new \InvalidArgumentException("Maximum remote candidates must be positive, got $maxRemoteCandidates");
		}
		if($maxNegotiations !== null && $maxNegotiations < 1){
			throw new \InvalidArgumentException("Maximum negotiations must be positive or null, got $maxNegotiations");
		}
		if($maxNegotiationsPerAddress !== null && $maxNegotiationsPerAddress < 1){
			throw new \InvalidArgumentException("Maximum negotiations per address must be positive or null, got $maxNegotiationsPerAddress");
		}
		if($maxNegotiations !== null && $maxNegotiationsPerAddress !== null && $maxNegotiationsPerAddress > $maxNegotiations){
			throw new \InvalidArgumentException("Maximum negotiations per address ($maxNegotiationsPerAddress) cannot be greater than the maximum negotiations ($maxNegotiations)");
		}
		if($gatheringTimeout <= 0.0 || $channelTimeout <= 0.0){
			throw new \InvalidArgumentException("Timeouts must be positive");
		}
		foreach($advertisedAddresses ?? [] as $address){
			if(InternetAddress::normalizeIp($address) === null){
				throw new \InvalidArgumentException("Advertised address \"$address\" is not an IP address");
			}
		}
	}
}
