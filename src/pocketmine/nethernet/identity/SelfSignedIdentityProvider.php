<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\nethernet\identity;

use pocketmine\nethernet\sdp\Fingerprint;
use function time;

final class SelfSignedIdentityProvider implements IdentityProvider{

	public const DEFAULT_DOMAIN = "self";
	public const DEFAULT_TOKEN_LIFETIME = 60;

	public function __construct(
		private readonly ServerIdentity $identity,
		private readonly string $domain = self::DEFAULT_DOMAIN,
		private readonly int $tokenLifetimeSeconds = self::DEFAULT_TOKEN_LIFETIME
	){
		if($domain === ""){
			throw new \InvalidArgumentException("Identity provider domain must not be empty");
		}
		if($tokenLifetimeSeconds < 1){
			throw new \InvalidArgumentException("Token lifetime must be positive, got $tokenLifetimeSeconds");
		}
	}

	public function issue(Fingerprint $localFingerprint) : IdentityAssertion{
		$issuedAt = time();
		$encodedKey = $this->identity->getPublicKey()->toBase64Der();

		$token = JsonWebToken::create(
			[JsonWebToken::HEADER_PUBLIC_KEY => $encodedKey],
			[
				JsonWebToken::CLAIM_EXPIRY => $issuedAt + $this->tokenLifetimeSeconds,
				JsonWebToken::CLAIM_ISSUED_AT => $issuedAt,
				JsonWebToken::CLAIM_PUBLIC_KEY => $encodedKey
			],
			$this->identity
		);

		return IdentityAssertion::create(
			$this->domain,
			$token,
			JsonWebSignature::signDetached($localFingerprint->toCanonicalPayload(), $this->identity)
		);
	}
}
