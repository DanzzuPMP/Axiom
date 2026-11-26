<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

namespace pocketmine\event\entity;

use pocketmine\entity\EffectInstance;
use pocketmine\entity\Entity;
use pocketmine\item\Potion;

class EntityDrinkPotionEvent extends EntityEvent{

	
	private $potion;

	
	private $effects;

	public function __construct(Entity $entity, Potion $potion){
		$this->entity = $entity;
		$this->potion = $potion;
		$this->effects = $potion->getAdditionalEffects();
	}

	public function getEffects(){
		return $this->effects;
	}

	public function getPotion(){
		return $this->potion;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
