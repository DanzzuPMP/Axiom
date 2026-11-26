<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\entity\behavior;

use pocketmine\block\Block;
use pocketmine\block\Grass;
use pocketmine\block\TallGrass;
use pocketmine\entity\Animal;
use pocketmine\level\particle\DestroyBlockParticle;
use pocketmine\network\mcpe\protocol\ActorEventPacket;
use function max;

class EatBlockBehavior extends Behavior{

	protected $duration;
	protected $mutexBits = 7;

	public function canStart() : bool{
		if($this->random->nextBoundedInt(1000) != 0) return false;

		$direction = $this->mob->getDirectionVector()->normalize();
		$coordinates = $this->mob->add($direction->x, 0, $direction->z);

		return $this->mob->level->getBlock($coordinates->down()) instanceof Grass or $this->mob->level->getBlock($coordinates) instanceof TallGrass;
	}

	public function onStart() : void{
		$this->mob->broadcastEntityEvent(ActorEventPacket::EAT_GRASS_ANIMATION);
		$this->duration = 40;
		$this->mob->getNavigator()->clearPath();
	}

	public function canContinue() : bool{
		return $this->duration > 0;
	}

	public function onTick() : void{
		$this->duration = max(0, $this->duration - 1);

		if($this->duration === 4){
			$pos = $this->mob->down();

			if($this->mob->level->getBlock($pos) instanceof Grass){
				$this->mob->level->addParticle(new DestroyBlockParticle($this->mob->floor(), Block::get(Block::GRASS)));
				$this->mob->level->setBlock($pos, Block::get(Block::DIRT));

				if($this->mob instanceof Animal){
					$this->mob->eatGrassBonus($pos);
				}
			}
		}
	}

	public function onEnd() : void{
		$this->duration = 0;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
