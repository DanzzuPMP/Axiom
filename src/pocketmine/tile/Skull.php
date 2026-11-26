<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\tile;

use pocketmine\item\Item;
use pocketmine\math\Vector3;
use pocketmine\nbt\LittleEndianNBTStream;
use pocketmine\nbt\NetworkLittleEndianNBTStream;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\network\mcpe\protocol\ProtocolInfo;
use pocketmine\Player;
use function floor;

class Skull extends Spawnable{
	public const TYPE_SKELETON = 0;
	public const TYPE_WITHER = 1;
	public const TYPE_ZOMBIE = 2;
	public const TYPE_HUMAN = 3;
	public const TYPE_CREEPER = 4;
	public const TYPE_DRAGON = 5;

	public const TAG_SKULL_TYPE = "SkullType"; 
	public const TAG_ROT = "Rot"; 
	public const TAG_MOUTH_MOVING = "MouthMoving"; 
	public const TAG_MOUTH_TICK_COUNT = "MouthTickCount"; 

	private $skullType;
	private $skullRotation;

	protected function readSaveData(CompoundTag $nbt) : void{
		$this->skullType = $nbt->getByte(self::TAG_SKULL_TYPE, self::TYPE_SKELETON, true);
		$this->skullRotation = $nbt->getByte(self::TAG_ROT, 0, true);
	}

	protected function writeSaveData(CompoundTag $nbt) : void{
		$nbt->setByte(self::TAG_SKULL_TYPE, $this->skullType);
		$nbt->setByte(self::TAG_ROT, $this->skullRotation);
	}

	public function setType(int $type){
		$this->skullType = $type;
		$this->onChanged();
	}

	public function getType() : int{
		return $this->skullType;
	}

	protected function addAdditionalSpawnData(CompoundTag $nbt) : void{
		$nbt->setByte(self::TAG_SKULL_TYPE, $this->skullType);
		$nbt->setByte(self::TAG_ROT, $this->skullRotation);
	}

	public function getProtocolSerializedSpawnCompound(int $playerProtocol) : string{
		if($playerProtocol < ProtocolInfo::PROTOCOL_100 && $this->skullType >= self::TYPE_DRAGON){
			
			$nbt = $this->getSpawnCompound();
			$nbt->setByte(self::TAG_SKULL_TYPE, self::TYPE_SKELETON);
			if($playerProtocol < ProtocolInfo::PROTOCOL_90){
				return (new LittleEndianNBTStream())->write($nbt);
			}
			return (new NetworkLittleEndianNBTStream())->write($nbt);
		}
		return parent::getProtocolSerializedSpawnCompound($playerProtocol);
	}

	protected static function createAdditionalNBT(CompoundTag $nbt, Vector3 $pos, ?int $face = null, ?Item $item = null, ?Player $player = null) : void{
		$nbt->setByte(self::TAG_SKULL_TYPE, $item !== null ? $item->getDamage() : self::TYPE_SKELETON);

		$rot = 0;
		if($face === Vector3::SIDE_UP and $player !== null){
			$rot = floor(($player->yaw * 16 / 360) + 0.5) & 0x0F;
		}
		$nbt->setByte(self::TAG_ROT, $rot);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
