<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\inventory;

use pocketmine\entity\Entity;
use pocketmine\level\Position;
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\protocol\ContainerClosePacket;
use pocketmine\network\mcpe\protocol\ContainerOpenPacket;
use pocketmine\network\mcpe\protocol\types\ContainerIds;
use pocketmine\Player;
use pocketmine\tile\Tile;

abstract class ContainerInventory extends BaseInventory{
	protected $holder;

	public function __construct(Vector3 $holder, array $items = [], int $size = null, string $title = null){
		$this->holder = $holder;
		parent::__construct($items, $size, $title);
	}

	public function onOpen(Player $who) : void{
		parent::onOpen($who);
		$pk = new ContainerOpenPacket();
		$pk->windowId = $who->getWindowId($this);
		$pk->type = $this->getNetworkType();
		$pk->slots = $this->getSize();
		$holder = $this->getHolder();

		$pk->x = $pk->y = $pk->z = 0;
		$pk->entityUniqueId = -1;

		if($holder instanceof Entity){
			$pk->entityUniqueId = $holder->getId();
		}elseif($holder instanceof Vector3){
			$pk->x = $holder->getFloorX();
			$pk->y = $holder->getFloorY();
			$pk->z = $holder->getFloorZ();
		}

		$who->setCurrentWindowType($pk->type);

		$who->dataPacket($pk);

		$this->sendContents($who);
	}

	public function onClose(Player $who) : void{
		$pk = new ContainerClosePacket();
		$pk->windowId = $who->getWindowId($this);
		$pk->windowType = $who->getCurrentWindowType();
		$pk->server = $who->getClosingWindowId() !== $pk->windowId;
		$who->dataPacket($pk);
		parent::onClose($who);
	}

	abstract public function getNetworkType() : int;

	public function getHolder(){
		return $this->holder;
	}

	/**
	 * Verifies that this container window is still open for $player and backed by an active, reachable block/tile.
	 */
	public function isAccessibleBy(Player $player) : bool{
		if($player->isClosed() || !$player->isAlive()){
			return false;
		}
		if($player->getWindowId($this) === ContainerIds::NONE){
			return false;
		}

		$holder = $this->getHolder();
		if($holder instanceof Tile){
			return !$holder->isClosed()
				&& $holder->isValid()
				&& $holder->getLevel() === $player->getLevel()
				&& $player->distanceSquared($holder->add(0.5, 0.5, 0.5)) <= 64;
		}
		if($holder instanceof Position){
			return $holder->isValid()
				&& $holder->getLevel() === $player->getLevel()
				&& $player->distanceSquared($holder->add(0.5, 0.5, 0.5)) <= 64;
		}

		return true;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
