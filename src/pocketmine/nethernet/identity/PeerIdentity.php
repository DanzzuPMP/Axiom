<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\nethernet\identity;

final class PeerIdentity{

	public function __construct(
		public readonly PublicKey $publicKey,
		public readonly string $providerDomain,
		public readonly JsonWebToken $token
	){}
}
