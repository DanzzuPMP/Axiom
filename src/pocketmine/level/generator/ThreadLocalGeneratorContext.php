<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\level\generator;

final class ThreadLocalGeneratorContext{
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
        private Generator $generator
    ){}

    public function getGenerator() : Generator{ return $this->generator; }
}

/* Based on PocketMine-MP (LGPL-3.0) */
