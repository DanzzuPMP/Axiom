<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\form;

use JsonSerializable;
use pocketmine\Player;

interface Form extends JsonSerializable{

	public function handleResponse(Player $player, $data) : void;
}

/* Based on PocketMine-MP (LGPL-3.0) */
