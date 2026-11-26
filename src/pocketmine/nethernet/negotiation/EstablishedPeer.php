<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\nethernet\negotiation;

use pocketmine\nethernet\identity\PeerIdentity;
use pocketmine\nethernet\transport\ChannelPair;
use pocketmine\nethernet\transport\PeerTransport;
use pocketmine\nethernet\utils\InternetAddress;

final class EstablishedPeer{

	public function __construct(
		public readonly PeerTransport $transport,
		public readonly ChannelPair $channels,
		public readonly string $networkId,
		public readonly InternetAddress $address,
		public readonly ?string $clientAddress,
		public readonly ?PeerIdentity $identity
	){}
}
