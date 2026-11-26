<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\tile;

use pocketmine\block\BlockIds;
use pocketmine\block\DaylightSensor;
use pocketmine\level\Level;
use pocketmine\nbt\tag\CompoundTag;

class DLDetector extends Spawnable{
	private $nbt;

	public function __construct(Level $level, CompoundTag $nbt){
		parent::__construct($level, $nbt);
		$this->scheduleUpdate();
	}

	public function getLightByTime() : int{
		$time = $this->getLevelNonNull()->getTime();
		if(($time >= Level::TIME_DAY and $time <= Level::TIME_SUNSET) or
			($time >= Level::TIME_SUNRISE and $time <= Level::TIME_FULL)
		){
			return 15;
		}

		return 0;
	}

	public function isActivated() : bool{
		if($this->getType() === BlockIds::DAYLIGHT_SENSOR){
			if($this->getLightByTime() === 15){
				return true;
			}

			return false;
		}else{
			if($this->getLightByTime() === 0){
				return true;
			}

			return false;
		}
	}

	private function getType() : int{
		return $this->getBlock()->getId();
	}

	public function onUpdate() : bool{
		if($this->closed){
			return false;
		}

		$this->timings->startTiming();

		if(($this->getLevelNonNull()->getServer()->getTick() % 3) === 0){ 
			$block = $this->getBlock();
			if(!$this->isActivated()){
				$block->deactivate();
			}else{
				$block->activate();
			}
		}

		$this->timings->stopTiming();

		return true;
	}

	protected function readSaveData(CompoundTag $nbt) : void{
		$this->nbt = $nbt;
	}

	protected function writeSaveData(CompoundTag $nbt) : void{

	}

	public function addAdditionalSpawnData(CompoundTag $nbt) : void{

	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
