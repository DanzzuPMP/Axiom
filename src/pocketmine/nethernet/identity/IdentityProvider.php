<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\nethernet\identity;

use pocketmine\nethernet\sdp\Fingerprint;

interface IdentityProvider{

	public function issue(Fingerprint $localFingerprint) : IdentityAssertion;
}
