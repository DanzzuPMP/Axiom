<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\entity\vehicle;

use pocketmine\block\BaseRail;
use pocketmine\entity\Entity;
use pocketmine\entity\Vehicle;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\item\Item;
use pocketmine\item\ItemFactory;
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\protocol\ActorEventPacket;
use pocketmine\Player;

class Minecart extends Vehicle{
	public const NETWORK_ID = self::MINECART;

	public $height = 0.7;
	public $width = 0.98;

	protected $gravity = 0.04;
	protected $drag = 0.05;

	protected function initEntity() : void{
		$this->setMaxHealth(6);
		$this->setHealth(6);
		$this->setHurtDirection(1);
		$this->setHurtTime(0);
		$this->setGenericFlag(self::DATA_FLAG_STACKABLE, true);

		parent::initEntity();
	}

	public function getRiderSeatPosition(int $seatNumber = 0) : Vector3{
		return new Vector3($seatNumber * 0.8, 0, 0);
	}

	public function getMountedYOffset() : float{
		return 0.0;
	}

	public function setClientPositionAndRotation(Vector3 $pos, float $yaw, float $pitch, int $clientMoveTicks, bool $immediate) : void{
		if($this->getRiddenByEntity() !== null && $this->distanceSquared($pos) <= 64){
			$this->setPositionAndRotation($pos, $yaw, $pitch);
			$this->resetMotion();
		}
	}

	public function attack(EntityDamageEvent $source) : void{
		$source->setBaseDamage($source->getBaseDamage() * 2);
		parent::attack($source);

		if($source->isCancelled()){
			return;
		}

		$isCreative = false;
		if($source instanceof EntityDamageByEntityEvent){
			$this->setHurtTime(10);
			$this->setHurtDirection(-$this->getHurtDirection());
			$this->broadcastEntityEvent(ActorEventPacket::HURT_ANIMATION);

			$damager = $source->getDamager();
			$isCreative = ($damager instanceof Player && $damager->isCreative());
		}

		if($isCreative || $this->getHealth() <= 0){
			$this->kill();
			if(!$isCreative){
				foreach($this->getDrops() as $drop){
					$this->level->dropItem($this, $drop);
				}
			}
		}
	}

	public function onUpdate(int $currentTick) : bool{
		if($this->closed){
			return false;
		}
		if($this->getHurtTime() > 0){
			$this->setHurtTime($this->getHurtTime() - 1);
		}
		if($this->isAlive() && $this->getHealth() < $this->getMaxHealth() && $this->ticksLived % 20 === 0){
			$this->setHealth($this->getHealth() + 1);
		}

		$block = $this->level->getBlock($this);
		if($block instanceof BaseRail){
			// Keep minecart seated cleanly on track without bouncing into rail AABB.
			$this->motion->y = 0.0;
		}

		return parent::onUpdate($currentTick);
	}

	public function getDrops() : array{
		return [
			ItemFactory::get(Item::MINECART)
		];
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
