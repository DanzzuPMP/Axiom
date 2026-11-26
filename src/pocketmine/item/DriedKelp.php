<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\item;

use pocketmine\network\mcpe\protocol\ProtocolInfo;

class DriedKelp extends Food{
	public function __construct(int $meta = 0){
		parent::__construct(self::DRIED_KELP, $meta, "Dried Kelp");
	}

	public function getFoodRestore() : int{
		return 1;
	}

	public function getSaturationRestore() : float{
		return 0.6;
	}

    public function getItemProtocol(int $protocol) : ?Item{
        if($protocol < ProtocolInfo::PROTOCOL_240){
            return ItemFactory::get(ItemIds::APPLE, 0); 
        }

        return parent::getItemProtocol($protocol);
    }
}

/* Based on PocketMine-MP (LGPL-3.0) */
