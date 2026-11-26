<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\entity\hostile;

use pocketmine\entity\Effect;
use pocketmine\entity\EffectInstance;
use pocketmine\entity\Entity;
use pocketmine\entity\Living;
use pocketmine\item\Item;
use pocketmine\item\ItemFactory;

class Stray extends Skeleton{

	public const NETWORK_ID = self::STRAY;

	public function getName() : string{
		return "Stray";
	}

	public function getDrops() : array{
		$drops = parent::getDrops();
		$drops[] = ItemFactory::get(Item::ARROW, 18);
		return $drops;
	}

	public function onCollideWithEntity(Entity $entity) : void{
		parent::onCollideWithEntity($entity);

		if($this->getTargetEntityId() === $entity->getId() and $entity instanceof Living){
			$entity->addEffect(new EffectInstance(Effect::getEffect(Effect::WITHER), 7 * 20, 1));
		}
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
