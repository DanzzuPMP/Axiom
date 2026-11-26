<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\nethernet\utils;

interface AddressBlockList{

	public function isBlocked(string $address) : bool;
}
