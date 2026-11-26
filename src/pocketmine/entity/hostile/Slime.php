<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\entity\hostile;

use pocketmine\entity\behavior\NearestAttackableTargetBehavior;
use pocketmine\entity\behavior\SlimeAttackBehavior;
use pocketmine\entity\behavior\SlimeFloatBehavior;
use pocketmine\entity\behavior\SlimeKeepOnJumpingBehavior;
use pocketmine\entity\behavior\SlimeRandomDirectionBehavior;
use pocketmine\entity\Entity;
use pocketmine\entity\helper\EntityMoveHelper;
use pocketmine\entity\helper\EntitySlimeMoveHelper;
use pocketmine\entity\Living;
use pocketmine\entity\Monster;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\item\Item;
use pocketmine\item\ItemFactory;
use pocketmine\level\biome\Biome;
use pocketmine\level\particle\GenericParticle;
use pocketmine\level\particle\Particle;
use pocketmine\nbt\tag\ByteTag;
use pocketmine\nbt\tag\IntTag;
use pocketmine\network\mcpe\protocol\LevelSoundEventPacket;
use pocketmine\Player;

class Slime extends Monster{

	public const NETWORK_ID = self::SLIME;

	public $height = 0;
	public $width = 0;

	public $squishAmount = 0;
	public $squishFactor = 0;
	public $prevSquishFactor = 0;

	protected $moveHelper;

	private $wasOnGround = false;

	public function getName() : string{
		return "Slime";
	}

	public function getMoveHelper() : EntityMoveHelper{
		return $this->moveHelper;
	}

	protected function initEntity() : void{
		parent::initEntity();

		$this->moveHelper = new EntitySlimeMoveHelper($this);

		if($this->namedtag->hasTag("Size", IntTag::class)){
			
			$this->setSlimeSize($this->namedtag->getInt("Size"));
			$this->namedtag->removeTag("Size");
		}elseif($this->namedtag->hasTag("Size", ByteTag::class)){
			$this->setSlimeSize($this->namedtag->getByte("Size"));
		}else{
			$i = $this->random->nextBoundedInt(3);

			if($i < 2 and $this->random->nextFloat() < 0.5){
				$i++;
			}

			$this->setSlimeSize(1 << $i);
		}

		$this->wasOnGround = boolval($this->namedtag->getByte("wasOnGround", 0));
	}

	protected function addBehaviors() : void{
		$this->behaviorPool->setBehavior(1, new SlimeFloatBehavior($this));
		$this->behaviorPool->setBehavior(2, new SlimeAttackBehavior($this));
		$this->behaviorPool->setBehavior(3, new SlimeRandomDirectionBehavior($this));
		$this->behaviorPool->setBehavior(5, new SlimeKeepOnJumpingBehavior($this));

		$this->targetBehaviorPool->setBehavior(2, new NearestAttackableTargetBehavior($this, Player::class, false));
	}

	protected function setSlimeSize(int $size) : void{
		$this->setScale($size);

		$this->updateBoundingBox(0.51 * $size, 0.51 * $size);
		$this->eyeHeight = 0.625 * $size;

		$this->setMaxHealth($size * $size);
		$this->setMovementSpeed(0.2 + 0.1 * $size);
		$this->setHealth($this->getMaxHealth());
	}

	public function getSlimeSize() : int{
		return intval($this->getScale());
	}

	public function saveNBT() : void{
		parent::saveNBT();

		$this->namedtag->setByte("Size", $this->getSlimeSize());
		$this->namedtag->setByte("wasOnGround", intval($this->wasOnGround));
	}

	protected function getParticleType() : int{
		return Particle::TYPE_SLIME;
	}

	public function fall(float $fallDistance) : void{
		$i = $this->getSlimeSize();

		for($j = 0; $j < $i * 8; ++$j){
			$f = $this->random->nextFloat() * pi() * 2;
			$f1 = $this->random->nextFloat() * 0.5 + 0.5;
			$f2 = sin($f) * $i * 0.5 * $f1;
			$f3 = cos($f) * $i * 0.5 * $f1;

			$this->level->addParticle(new GenericParticle($this->add($f2, 0, $f3), $this->getParticleType()));
		}

		if($this->makesSoundOnLand()){
			$this->level->broadcastLevelSoundEvent($this, $this->getSlimeSize() > 1 ? LevelSoundEventPacket::SOUND_SQUISH_BIG : LevelSoundEventPacket::SOUND_SQUISH_SMALL, -1, self::NETWORK_ID);
		}
	}

	public function onUpdate(int $currentTick) : bool{
		$this->squishFactor += ($this->squishAmount - $this->squishFactor) * 0.5;
		$this->prevSquishFactor = $this->squishFactor;

		$hasUpdate = parent::onUpdate($currentTick);

		

		if(!$this->isImmobile()){
			if($this->onGround and !$this->wasOnGround){
				$this->squishAmount = -0.5;
			}elseif(!$this->onGround and $this->wasOnGround){
				$this->squishAmount = 1.0;
			}
		}

		$this->wasOnGround = $this->onGround;

		$this->alterSquishAmount();

		return $hasUpdate;
	}

	protected function alterSquishAmount() : void{
		$this->squishAmount *= 0.6;
	}

	public function getJumpDelay() : int{
		return $this->random->nextBoundedInt(20) + 10;
	}

	public function onDeath() : void{
		parent::onDeath();

		$i = $this->getSlimeSize();

		if($i > 1){
			$j = 2 + $this->random->nextBoundedInt(3);

			for($k = 0; $k < $j; ++$k){
				$f = (($k % 2) - 0.5) * $i / 4;
				$f1 = (($k / 2) - 0.5) * $i / 4;

				$slime = Entity::createEntity(static::NETWORK_ID, $this->level, Entity::createBaseNBT($this));

				if($slime instanceof Slime){
					if($this->getNameTag() !== ""){
						$slime->setNameTag($this->getNameTag());
					}

					$slime->setImmobile(false);
					$slime->setSlimeSize(intval($i / 2));
					$slime->setPositionAndRotation($this->add($f, 0.5, $f1), $this->random->nextFloat() * 360, 0);

					$slime->spawnToAll();
				}
			}
		}
	}

	

	public function onCollideWithPlayer(Player $player) : void{
		if($this->canDamagePlayer()){
			$this->attackTo($player);
		}
	}

	protected function attackTo(Living $entity) : void{
		$i = $this->getSlimeSize();

		if(!$entity->isInvisible() and $this->distanceSquared($entity) < 0.6 * $i * 0.6 * $i){
			$entity->attack(new EntityDamageByEntityEvent($this, $entity, EntityDamageEvent::CAUSE_ENTITY_ATTACK, $this->getAttackStrength()));
		}
	}

	public function canDamagePlayer() : bool{
		return $this->getSlimeSize() > 1;
	}

	public function canSpawnHere() : bool{
		if($this->level->random->nextBoundedInt(4) !== 1){
			return false;
		}else{
			$biome = $this->level->getBiome($this->getFloorX(), $this->getFloorZ());

			if(($biome->getId() === Biome::SWAMP and $this->y > 50 and $this->y < 70 and $this->level->random->nextFloat() < 0.5) or ($this->random->nextBoundedInt(10) === 0 and $this->y < 40)){
				return parent::canSpawnHere();
			}

			return $this->level->getProvider()->getGenerator() === "flat";
		}
	}

	public function getDrops() : array{
		return $this->getSlimeSize() === 1 ? [ItemFactory::get(Item::SLIME_BALL)] : [];
	}

	public function getXpDropAmount() : int{
		return $this->getSlimeSize();
	}

	public function getVerticalFaceSpeed() : int{
		return 0;
	}

	public function makesSoundOnJump() : bool{
		return $this->getSlimeSize() > 0;
	}

	public function makesSoundOnLand() : bool{
		return $this->getSlimeSize() > 2;
	}

	public function getAttackStrength() : float{
		return $this->getSlimeSize();
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
