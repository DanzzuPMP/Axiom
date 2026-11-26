<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\nethernet\identity;

use pocketmine\nethernet\sdp\Fingerprint;
use function time;

final class AssertionIdentityVerifier{

	public function __construct(
		public readonly bool $allowAnonymous = false,
		public readonly ?TokenVerifier $tokenVerifier = null
	){}

	public function verify(?string $attributeValue, Fingerprint $remoteFingerprint) : ?PeerIdentity{
		if($attributeValue === null){
			if(!$this->allowAnonymous){
				throw new IdentityException("Offer has no identity assertion");
			}

			return null;
		}

		try{
			$assertion = IdentityAssertion::parse($attributeValue);
			$token = $assertion->getToken();
			$token->checkTimestamps(time());
			$this->tokenVerifier?->check($token);
			$assertion->verifyFingerprint($remoteFingerprint);
			return new PeerIdentity($token->getPublicKey(), $assertion->getDomain(), $token);
		}catch(IdentityException $e){
			if($this->allowAnonymous){
				return null;
			}
			throw $e;
		}
	}
}
