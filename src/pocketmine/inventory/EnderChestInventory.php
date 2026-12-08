<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\inventory;

use pocketmine\level\Position;
use pocketmine\network\mcpe\protocol\LevelSoundEventPacket;
use pocketmine\network\mcpe\protocol\types\WindowTypes;
use pocketmine\Player;
use pocketmine\tile\EnderChest;

class EnderChestInventory extends ChestInventory{

	protected $holder;

	public function __construct(){
		ContainerInventory::__construct(new Position());
	}

	public function getNetworkType() : int{
		return WindowTypes::CONTAINER;
	}

	public function getName() : string{
		return "EnderChest";
	}

	public function getDefaultSize() : int{
		return 27;
	}

	public function setHolderPosition(EnderChest $enderChest){
		$this->holder->setComponents($enderChest->getFloorX(), $enderChest->getFloorY(), $enderChest->getFloorZ());
		$this->holder->setLevel($enderChest->getLevelNonNull());
	}

	protected function getOpenSound() : int{
		return LevelSoundEventPacket::SOUND_ENDERCHEST_OPEN;
	}

	protected function getCloseSound() : int{
		return LevelSoundEventPacket::SOUND_ENDERCHEST_CLOSED;
	}

	public function getHolder(){
		return $this->holder;
	}

	public function isAccessibleBy(Player $player) : bool{
		if(!parent::isAccessibleBy($player)){
			return false;
		}
		$holder = $this->getHolder();
		return $holder instanceof Position
			&& $holder->isValid()
			&& $holder->getLevelNonNull()->getTile($holder) instanceof EnderChest;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
