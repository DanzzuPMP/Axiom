<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\nethernet\identity;

interface TokenVerifier{

	public function check(JsonWebToken $token) : void;
}
