<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\block;

use pocketmine\item\Item;
use pocketmine\Player;

class DaylightSensorInverted extends DaylightSensor{
	protected $id = self::DAYLIGHT_SENSOR_INVERTED;

	public function onActivate(Item $item, Player $player = null) : bool{
		$this->getLevelNonNull()->setBlock($this, new DaylightSensor(), true, true);
		$this->getTile()->onUpdate();

		return true;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
