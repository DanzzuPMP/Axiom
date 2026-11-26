<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\event\player;

use pocketmine\entity\Entity;
use pocketmine\event\Cancellable;
use pocketmine\item\Item;
use pocketmine\math\Vector3;
use pocketmine\Player;

class PlayerInteractEntityEvent extends PlayerEvent implements Cancellable{

	protected $entity;
	protected $item;
	protected $clickPos;

	public function __construct(Player $player, Entity $entity, Item $item, Vector3 $clickPos){
		$this->player = $player;
		$this->entity = $entity;
		$this->item = $item;
		$this->clickPos = $clickPos;
	}

	public function getEntity() : Entity{
		return $this->entity;
	}

	public function getItem() : Item{
		return $this->item;
	}

	public function getClickPosition() : Vector3{
		return $this->clickPos;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
