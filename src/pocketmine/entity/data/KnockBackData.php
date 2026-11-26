<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\entity\data;

class KnockBackData{
	public bool $activeVerticalLimit = false;

	public function __construct(
        private readonly bool $vanilla = true,
		private readonly float $x = 0.4,
		private readonly float $y = 0.4,
		private readonly int $delay = 10,
		private readonly bool $verticalLimitEnabled = true,
		private readonly float $verticalLimit = 2.5,
		private readonly float $vericalLimitMultiplier = 0.85
	){}

    public function isVanilla() : bool{
        return $this->vanilla;
    }

	public function getX() : float{
		return $this->x;
	}

	public function getY() : float{
		return $this->y;
	}

	public function getDelay() : int{
		return $this->delay;
	}

	public function isVerticalLimitEnabled() : bool{
		return $this->verticalLimitEnabled;
	}

	public function getVerticalLimit() : float{
		return $this->verticalLimit;
	}

	public function getVericalLimitMultiplier() : float{
		return $this->vericalLimitMultiplier;
	}

	public function isActiveVerticalLimit() : bool{
		return $this->activeVerticalLimit;
	}

    public function setActiveVerticalLimit(bool $active) : void{
        $this->activeVerticalLimit = $active;
    }
}

/* Based on PocketMine-MP (LGPL-3.0) */
