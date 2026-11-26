<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\multiversion\actor;

use function array_diff;
use function file_get_contents;
use function krsort;
use function scandir;
use const pocketmine\RESOURCE_PATH;

class AvailableActorIdentifiersPalette{
    protected static $actorIds = null;

    public static function init() : void{
        self::$actorIds = [];
        $actorIdsDirectory = RESOURCE_PATH . '/vanilla/actor/';
        foreach(array_diff(scandir($actorIdsDirectory), ["..", "."]) as $protocol){
            self::$actorIds[$protocol] = file_get_contents($actorIdsDirectory . $protocol . '/entity_identifiers.nbt');
        }
        krsort(self::$actorIds);
    }

    public static function getActorIdsCache(int $playerProtocol) : string{
        foreach(self::$actorIds as $protocol => $cache){
            if($playerProtocol >= $protocol){
                return $cache;
            }
        }
        return "";
    }
}

/* Based on PocketMine-MP (LGPL-3.0) */
