<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\item;

use pocketmine\network\mcpe\protocol\ProtocolInfo;

class Arrow extends Item{
	public function __construct(int $meta = 0){
		parent::__construct(self::ARROW, $meta, "Arrow");
	}

    public function getItemProtocol(int $protocol) : ?Item{
        if($protocol < ProtocolInfo::PROTOCOL_280){
            if($this->getDamage() >= 38){
                return new Arrow();
            }
        }

        return parent::getItemProtocol($protocol);
    }
}

/* Based on PocketMine-MP (LGPL-3.0) */
