<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\block;

class UndyedShulkerBox extends ShulkerBox{
    protected $id = self::UNDYED_SHULKER_BOX;

    public function getName() : string{
        return "Undyed Shulker Box";
    }
}

/* Based on PocketMine-MP (LGPL-3.0) */
