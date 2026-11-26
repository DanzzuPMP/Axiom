<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\entity;

use InvalidArgumentException;
use pocketmine\utils\Color;
use function max;
use const INT32_MAX;

class EffectInstance{
	private $effectType;

	private $duration;

	private $amplifier;

	private $visible;

	private $ambient;

	private $color;

	public function __construct(Effect $effectType, ?int $duration = null, int $amplifier = 0, bool $visible = true, bool $ambient = false, ?Color $overrideColor = null){
		$this->effectType = $effectType;
		$this->setDuration($duration ?? $effectType->getDefaultDuration());
		$this->amplifier = $amplifier;
		$this->visible = $visible;
		$this->ambient = $ambient;
		$this->color = $overrideColor ?? $effectType->getColor();
	}

	public function getId() : int{
		return $this->effectType->getId();
	}

	public function getType() : Effect{
		return $this->effectType;
	}

	public function getDuration() : int{
		return $this->duration;
	}

	public function setDuration(int $duration) : EffectInstance{
		if($duration < 0 or $duration > INT32_MAX){
			throw new InvalidArgumentException("Effect duration must be in range 0 - " . INT32_MAX . ", got $duration");
		}
		$this->duration = $duration;

		return $this;
	}

	public function decreaseDuration(int $ticks) : EffectInstance{
		$this->duration = max(0, $this->duration - $ticks);

		return $this;
	}

	public function hasExpired() : bool{
		return $this->duration <= 0;
	}

	public function getAmplifier() : int{
		return $this->amplifier;
	}

	public function getEffectLevel() : int{
		return $this->amplifier + 1;
	}

	public function setAmplifier(int $amplifier) : EffectInstance{
		$this->amplifier = $amplifier;

		return $this;
	}

	public function isVisible() : bool{
		return $this->visible;
	}

	public function setVisible(bool $visible = true) : EffectInstance{
		$this->visible = $visible;

		return $this;
	}

	public function isAmbient() : bool{
		return $this->ambient;
	}

	public function setAmbient(bool $ambient = true) : EffectInstance{
		$this->ambient = $ambient;

		return $this;
	}

	public function getColor() : Color{
		return clone $this->color;
	}

	public function setColor(Color $color) : EffectInstance{
		$this->color = clone $color;

		return $this;
	}

	public function resetColor() : EffectInstance{
		$this->color = $this->effectType->getColor();

		return $this;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
