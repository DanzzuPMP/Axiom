<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol\types;

use pocketmine\network\mcpe\NetworkBinaryStream;

interface PlayerBlockAction{

    public function getActionType() : int;

    public function write(NetworkBinaryStream $out) : void;
}

/* Based on PocketMine-MP (LGPL-3.0) */
