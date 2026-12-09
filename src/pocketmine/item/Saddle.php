<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\item;

use pocketmine\entity\Entity;
use pocketmine\entity\passive\Horse;
use pocketmine\entity\passive\Pig;
use pocketmine\network\mcpe\protocol\LevelSoundEventPacket;
use pocketmine\Player;

class Saddle extends Item{
	public function __construct(int $meta = 0){
		parent::__construct(self::SADDLE, $meta, "Saddle");
	}

	public function getMaxStackSize() : int{
		return 1;
	}

	public function onInteractWithEntity(Player $player, Entity $entity) : bool{
		if($entity instanceof Pig){
			if(!$entity->isSaddled() and !$entity->isBaby()){
				$entity->setSaddled(true);
				$entity->level->broadcastLevelSoundEvent($entity, LevelSoundEventPacket::SOUND_SADDLE);
				$this->pop();
			}

			return true;
		}
		if($entity instanceof Horse){
			if($entity->isTamed() && !$entity->isSaddled() && !$entity->isBaby()){
				$entity->getInventory()->setSaddle(ItemFactory::get(Item::SADDLE));
				$entity->setSaddled(true);
				$entity->level->broadcastLevelSoundEvent($entity, LevelSoundEventPacket::SOUND_SADDLE);
				$this->pop();
				return true;
			}
		}
		return false;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
