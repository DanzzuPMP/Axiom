<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\tile;

use pocketmine\nbt\tag\CompoundTag;

class PistonHead extends Spawnable{
	public const TAG_PROGRESS = "Progress";
	public const TAG_STATE = "State";
	public const TAG_STICKY = "Sticky";

	protected $progress;
	protected $state;
	protected $sticky;

	public function getProgress() : float{
		return $this->progress;
	}

	public function setProgress(float $progress) : void{
		$this->progress = $progress;
	}

	public function getState() : int{
		return $this->state;
	}

	public function setState(int $state) : void{
		$this->state = $state;
	}

	public function getSticky() : int{
		return $this->sticky;
	}

	public function setSticky(int $sticky) : void{
		$this->sticky = $sticky;
	}

	protected function readSaveData(CompoundTag $nbt) : void{
		$this->progress = $nbt->getFloat(self::TAG_PROGRESS, 0.0, true);
		$this->state = $nbt->getByte(self::TAG_STATE, 0, true);
		$this->sticky = $nbt->getByte(self::TAG_STICKY, 0, true);
	}

	public function getDefaultName() : string{
		return "PistonHead";
	}

	protected function writeSaveData(CompoundTag $nbt) : void{
		$nbt->setFloat(self::TAG_PROGRESS, $this->progress, true);
		$nbt->setByte(self::TAG_STATE, $this->state, true);
		$nbt->setByte(self::TAG_STICKY, $this->sticky, true);
	}

	public function addAdditionalSpawnData(CompoundTag $nbt) : void{
		$nbt->setFloat(self::TAG_PROGRESS, $this->progress);
		$nbt->setByte(self::TAG_STATE, $this->state);
		$nbt->setByte(self::TAG_STICKY, $this->sticky);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
