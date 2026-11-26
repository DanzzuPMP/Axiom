<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\event\player;

use pocketmine\event\Cancellable;
use pocketmine\Player;

class PlayerMissSwingEvent extends PlayerEvent implements Cancellable{

    public function __construct(Player $player){
        $this->player = $player;
    }
}

/* Based on PocketMine-MP (LGPL-3.0) */
