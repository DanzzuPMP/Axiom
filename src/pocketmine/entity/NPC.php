<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\entity;

use pocketmine\Player;
use pocketmine\entity\Human;
use pocketmine\level\Level;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\ListTag;
use pocketmine\nbt\tag\FloatTag;
use pocketmine\nbt\tag\DoubleTag;
use pocketmine\nbt\tag\StringTag;
use pocketmine\nbt\tag\ByteArrayTag;
use pocketmine\entity\Skin;

class NPC extends Human {

    protected $skin;

    public function __construct(Level $level, float $x, float $y, float $z, float $yaw, float $pitch, Skin $skin) {
        $this->skin = $skin;

        $nbt = new CompoundTag("", [
            new ListTag("Pos", [
                new DoubleTag("", $x),
                new DoubleTag("", $y),
                new DoubleTag("", $z)
            ]),
            new ListTag("Motion", [
                new DoubleTag("", 0.0),
                new DoubleTag("", 0.0),
                new DoubleTag("", 0.0)
            ]),
            new ListTag("Rotation", [
                new FloatTag("", $yaw),
                new FloatTag("", $pitch)
            ]),
            new CompoundTag("Skin", [
                new ByteArrayTag("Data", $skin->getSkinData()),
                new StringTag("Name", $skin->getSkinId())
            ])
        ]);

        parent::__construct($level, $nbt);
        $this->setSkin($skin);
        $this->sendSkin();
        $this->spawnToAll();
    }

    public function spawnToAll(): void {
        foreach ($this->getLevelNonNull()->getPlayers() as $player) {
            $this->spawnTo($player);
        }
    }

    public function spawnTo(Player $player): void {
        parent::spawnTo($player);
    }

    public function despawnFromAll(): void {
        foreach ($this->getLevelNonNull()->getPlayers() as $player) {
            $this->despawnFrom($player, true);
        }
    }

    public function despawnFrom(Player $player, bool $send = true): void {
        parent::despawnFrom($player, $send);
    }
}

/* Based on PocketMine-MP (LGPL-3.0) */
