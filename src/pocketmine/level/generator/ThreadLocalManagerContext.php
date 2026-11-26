<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\level\generator;

use pocketmine\level\SimpleChunkManager;

final class ThreadLocalManagerContext{
    private static array $contexts = [];

    public static function register(self $context, int $worldId) : void{
        self::$contexts[$worldId] = $context;
    }

    public static function unregister(int $worldId) : void{
        unset(self::$contexts[$worldId]);
    }

    public static function fetch(int $worldId) : ?self{
        return self::$contexts[$worldId] ?? null;
    }

    public function __construct(
        private SimpleChunkManager $manager
    ){}

    public function getManager() : SimpleChunkManager{ return $this->manager; }
}

/* Based on PocketMine-MP (LGPL-3.0) */
