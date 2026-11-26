<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\tile;

use pocketmine\nbt\tag\ByteTag;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\IntTag;
use pocketmine\nbt\tag\ShortTag;
use pocketmine\utils\Binary;
use pocketmine\utils\Color;

class Cauldron extends Spawnable{

	protected $potionId = -1;
	protected $splashPotion = false;
	protected $customColor;

	public function getName() : string{
		return "Cauldron";
	}

	protected function readSaveData(CompoundTag $nbt) : void{
		if($nbt->hasTag("PotionId", ShortTag::class)){
	    	$this->potionId = $nbt->getShort("PotionId", -1);
		}
		if($nbt->hasTag("SplashPotion", ByteTag::class)){
	    	$this->splashPotion = boolval($nbt->getByte("SplashPotion", 0));
		}

		if($nbt->hasTag("CustomColor", IntTag::class)){
			$this->customColor = Color::fromARGB(Binary::unsignInt($nbt->getInt("CustomColor")));
		}
	}

	protected function writeSaveData(CompoundTag $nbt) : void{
		$nbt->setShort("PotionId", $this->potionId);
		$nbt->setByte("SplashPotion", intval($this->splashPotion));

		if($this->customColor !== null){
			$nbt->setInt("CustomColor", Binary::signInt($this->customColor->toARGB()));
		}
	}

	protected function addAdditionalSpawnData(CompoundTag $nbt) : void{
		$this->writeSaveData($nbt);
	}

	public function getCustomColor() : ?Color{
		return $this->customColor;
	}

	public function setCustomColor(?Color $customColor) : void{
		$this->customColor = $customColor;
		$this->onChanged();
	}

	public function getPotionId() : int{
		return $this->potionId;
	}

	public function setPotionId(int $potionId) : void{
		$this->potionId = $potionId;
		$this->onChanged();
	}

	public function hasPotion() : bool{
		return $this->potionId !== -1;
	}

	public function isSplashPotion() : bool{
		return $this->splashPotion;
	}

	public function setSplashPotion(bool $splashPotion) : void{
		$this->splashPotion = $splashPotion;
		$this->onChanged();
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
