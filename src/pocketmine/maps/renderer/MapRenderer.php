<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\maps\renderer;

use pocketmine\maps\MapData;
use pocketmine\Player;

abstract class MapRenderer{
	public function initialize(MapData $mapData) : void{

	}

	public abstract function render(MapData $mapData, Player $player) : void;

	public function onMapCreated(Player $player, MapData $mapData) : void{

	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
