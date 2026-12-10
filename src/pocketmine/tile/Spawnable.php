<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\tile;

use pocketmine\level\Level;
use pocketmine\nbt\NetworkLittleEndianNBTStream;
use pocketmine\nbt\LittleEndianNBTStream;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\IntTag;
use pocketmine\nbt\tag\StringTag;
use pocketmine\network\mcpe\protocol\BlockActorDataPacket;
use pocketmine\network\mcpe\protocol\ProtocolInfo;
use pocketmine\Player;

abstract class Spawnable extends Tile{
	private $spawnCompoundCache = null;
	private $oldSpawnCompoundCache = null;

	private static $nbtWriter = null;
	private static $oldNbtWriter = null;

	public function createSpawnPacket() : BlockActorDataPacket{
		$pk = new BlockActorDataPacket();
		$pk->x = $this->x;
		$pk->y = $this->y;
		$pk->z = $this->z;
		$pk->namedtag = $this->getSerializedSpawnCompound();

		return $pk;
	}

	public function spawnTo(Player $player) : bool{
		if($this->closed){
			return false;
		}
		if($player->getProtocol() < ProtocolInfo::PROTOCOL_90 && ($this instanceof Banner || $this instanceof EnderChest || $this instanceof ShulkerBox)){
			return false;
		}

		$pk = new BlockActorDataPacket();
		$pk->x = $this->x;
		$pk->y = $this->y;
		$pk->z = $this->z;
		$pk->namedtag = $this->getProtocolSerializedSpawnCompound($player->getProtocol());
		$player->dataPacket($pk);

		return true;
	}

	public function __construct(Level $level, CompoundTag $nbt){
		parent::__construct($level, $nbt);
		$this->spawnToAll();
	}

	public function spawnToAll(){
		if($this->closed){
			return;
		}

		$viewers = $this->level->getViewersForPosition($this);
		foreach($viewers as $viewer){
			$this->spawnTo($viewer);
		}
	}

	protected function onChanged() : void{
		$this->spawnCompoundCache = null;
		$this->oldSpawnCompoundCache = null;
		$this->spawnToAll();

		$this->level->clearChunkCache($this->getFloorX() >> 4, $this->getFloorZ() >> 4);
	}

	final public function getSerializedSpawnCompound() : string{
		if($this->spawnCompoundCache === null){
			if(self::$nbtWriter === null){
				self::$nbtWriter = new NetworkLittleEndianNBTStream();
			}

			$this->spawnCompoundCache = self::$nbtWriter->write($this->getSpawnCompound());
		}

		return $this->spawnCompoundCache;
	}

	final public function getSpawnCompound() : CompoundTag{
		$nbt = new CompoundTag("", [
			new StringTag(self::TAG_ID, static::getSaveId()),
			new IntTag(self::TAG_X, $this->x),
			new IntTag(self::TAG_Y, $this->y),
			new IntTag(self::TAG_Z, $this->z)
		]);
		$this->addAdditionalSpawnData($nbt);
		return $nbt;
	}

	public function getProtocolSerializedSpawnCompound(int $playerProtocol) : string{
	    if($playerProtocol < ProtocolInfo::PROTOCOL_90){
			if(self::$oldNbtWriter === null){
				self::$oldNbtWriter = new LittleEndianNBTStream();
			}

			return $this->oldSpawnCompoundCache = self::$oldNbtWriter->write($this->getSpawnCompound());
	    }

		return $this->getSerializedSpawnCompound();
	}

	abstract protected function addAdditionalSpawnData(CompoundTag $nbt) : void;

	public function updateCompoundTag(CompoundTag $nbt, Player $player) : bool{
		return false;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
