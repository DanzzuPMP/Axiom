<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\nethernet\identity;

final class SelfSignedTokenVerifier implements TokenVerifier{

	public function check(JsonWebToken $token) : void{
		if(!$token->isSignedBy($token->getPublicKey())){
			throw new IdentityException("Token is not signed by the key it carries");
		}
	}
}
