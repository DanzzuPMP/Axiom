<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\block;

class RedstoneLamp extends Solid{

	protected $id = self::REDSTONE_LAMP;

	public function __construct(int $meta = 0){
		$this->meta = $meta;
	}

	public function getName() : string{
		return "Redstone Lamp";
	}

	public function getHardness() : float{
		return 0.3;
	}

	public function turnOn() : bool{
		$this->getLevelNonNull()->setBlock($this, new LitRedstoneLamp(), true, true);

		return true;
	}

	public function turnOff() : bool{
		return true;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
