<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\block;

use pocketmine\item\Item;

class LitRedstoneLamp extends Solid implements ElectricalAppliance{
	protected $id = self::LIT_REDSTONE_LAMP;

	public function __construct(int $meta = 0){
		$this->meta = $meta;
	}

	public function getName() : string{
		return "Lit Redstone Lamp";
	}

	public function getLightLevel() : int{
		return 15;
	}

	public function turnOn() : bool{
		$this->meta = 0;
		$this->getLevelNonNull()->setBlock($this, $this, true, false);
		return true;
	}

	public function turnOff() : bool{
		$this->getLevelNonNull()->setBlock($this, new RedstoneLamp(), true, true);
		return true;
	}

	public function getDrops(Item $item) : array{
		return [
			Item::get(Item::REDSTONE_LAMP, 0, 1)
		];
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
