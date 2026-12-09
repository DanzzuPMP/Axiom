<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\entity\passive;

use pocketmine\entity\Attribute;
use pocketmine\entity\Effect;
use pocketmine\entity\EntityIds;
use pocketmine\entity\Living;
use pocketmine\entity\Tamable;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\item\Item;
use pocketmine\item\ItemFactory;
use pocketmine\level\particle\HappyVillagerParticle;
use pocketmine\level\particle\HeartParticle;
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\protocol\ActorEventPacket;
use pocketmine\network\mcpe\protocol\LevelSoundEventPacket;
use pocketmine\network\mcpe\protocol\UpdateAttributesPacket;
use pocketmine\Player;
use function boolval;
use function intval;
use function max;
use function min;
use function mt_rand;
use function sin;
use function cos;
use const M_PI;

abstract class AbstractHorse extends Tamable{

	protected $jumpPower = 0.0;
	protected $isJumpRearing = false;
	protected $rearingCounter = 0;

	protected $horseJumping = false;
	protected int $temper = 0;
	protected int $wildRideTicks = 0;

	public function getJumpPower() : float{
		return $this->jumpPower;
	}

	public function setJumpPower(float $jumpPowerIn) : void{
		if($this->isSaddled()){
			if($jumpPowerIn < 0){
				$jumpPowerIn = 0;
			}else{
				$this->isJumpRearing = true;
				$this->rearUp(false);
			}

			if($jumpPowerIn >= 90){
				$this->jumpPower = 1.0;
			}else{
				$this->jumpPower = 0.4 + 0.4 * $jumpPowerIn / 90;
			}
		}
	}

	public function isHorseJumping() : bool{
		return $this->horseJumping;
	}

	public function setHorseJumping(bool $horseJumping) : void{
		$this->horseJumping = $horseJumping;
	}

	protected function initEntity() : void{
		$this->setSaddled(boolval($this->namedtag->getByte("Saddled", 0)));
		$this->setChested(boolval($this->namedtag->getByte("Chested", 0)));
		$this->temper = max(0, min(100, $this->namedtag->getInt("Temper", mt_rand(0, 35))));

		$this->propertyManager->setByte(self::DATA_CONTAINER_TYPE, 12);
		$this->propertyManager->setInt(self::DATA_CONTAINER_BASE_SIZE, 2);

		parent::initEntity();
	}

	public function getTemper() : int{
		return $this->temper;
	}

	public function setTemper(int $temper) : void{
		$this->temper = max(0, min(100, $temper));
	}

	public function increaseTemper(int $amount) : int{
		$this->temper = max(0, min(100, $this->temper + $amount));
		return $this->temper;
	}

	protected function getModifiedMaxHealth() : int{
		return 15 + mt_rand(0, 7) + mt_rand(0, 8);
	}

	protected function getModifiedJumpStrength() : float{
		$r1 = mt_rand(0, 1000000) / 1000000.0;
		$r2 = mt_rand(0, 1000000) / 1000000.0;
		$r3 = mt_rand(0, 1000000) / 1000000.0;
		return 0.4 + $r1 * 0.2 + $r2 * 0.2 + $r3 * 0.2;
	}

	protected function getModifiedMovementSpeed() : float{
		$r1 = mt_rand(0, 1000000) / 1000000.0;
		$r2 = mt_rand(0, 1000000) / 1000000.0;
		$r3 = mt_rand(0, 1000000) / 1000000.0;
		return (0.45 + $r1 * 0.3 + $r2 * 0.3 + $r3 * 0.3) * 0.25;
	}

	public function fall(float $fallDistance) : void{
		$damage = ceil($fallDistance / 2 - 3);
		if($damage > 0){
			$this->attack(new EntityDamageEvent($this, EntityDamageEvent::CAUSE_FALL, $damage));

			if(($rider = $this->getRiddenByEntity()) !== null){
				$rider->attack(new EntityDamageEvent($rider, EntityDamageEvent::CAUSE_FALL, $damage));
			}
		}
	}

	public function onUpdate(int $currentTick) : bool{
		if($this->closed){
			return false;
		}
		if($this->clientMoveTicks > 0){
			$this->setPositionAndRotation($this->clientPos, $this->clientYaw, $this->clientPitch);

			$this->clientMoveTicks--;
		}

		if($this->rearingCounter > 0 and ++$this->rearingCounter > 20){
			$this->rearingCounter = 0;
			$this->setRearing(false);
		}

		if(!$this->isRearing()){
			$this->isJumpRearing = false;
		}

		$rider = $this->getRiddenByEntity();
		$drivenUpdate = false;
		if($rider instanceof Player){
			if(!$rider->isAlive() || $rider->closed || $rider->getLevelNonNull() !== $this->getLevelNonNull()){
				$rider->dismountEntity();
			}elseif(!$this->isTamed()){
				++$this->wildRideTicks;
				if($this->wildRideTicks >= 45){
					$this->wildRideTicks = 0;
					$chance = $this->increaseTemper(10);
					if(mt_rand(0, 99) < $chance){
						$this->tameWithPlayer($rider);
					}else{
						$this->broadcastEntityEvent(ActorEventPacket::TAME_FAIL);
						$this->rearUp(true);
						$this->throwRider();
					}
				}
			}elseif($this->isImmobile() || !($this->server->mobAiEnabled ?? false) || (($currentTick + $this->id) % max(1, (int) ($this->server->mobAiTickInterval ?? 2))) !== 0){
				// Drive ridden horse smoothly even when generic ambient Mob AI is disabled in axiom.yml
				$this->moveWithHeading($rider->getMoveStrafing(), $rider->getMoveForward());
				$this->sendAttributes();
				$rider->resetFallDistance();
				if($rider->isUnderwater()){
					$this->throwRider();
				}
				$drivenUpdate = true;
			}
			if($this->getRiddenByEntity() !== null){
				$this->updateRiderPosition();
			}
		}else{
			$this->wildRideTicks = 0;
		}

		return parent::onUpdate($currentTick) || $drivenUpdate;
	}

	public function tameWithPlayer(Player $player) : void{
		$this->setTamed(true);
		$this->setOwningEntity($player);
		$this->setTemper(100);
		$this->wildRideTicks = 0;
		$this->setRearing(false);
		$this->broadcastEntityEvent(ActorEventPacket::TAME_SUCCESS);
		for($i = 0; $i < 7; ++$i){
			$this->level->addParticle(new HeartParticle($this->add(mt_rand(-8, 8) / 10.0, 1.3 + mt_rand(0, 6) / 10.0, mt_rand(-8, 8) / 10.0)));
		}
		$this->level->broadcastLevelSoundEvent($this, LevelSoundEventPacket::SOUND_MAD, -1, EntityIds::HORSE);
		$this->sendAttributes(true);
	}

	public function onBehaviorUpdate() : bool{
		$hasUpdate = parent::onBehaviorUpdate();

		$this->sendAttributes();

		$rider = $this->getRiddenByEntity();
		if($rider !== null){
			$rider->resetFallDistance();

			if($rider->isUnderwater()){
				$this->throwRider();
			}
		}

		return $hasUpdate;
	}

	public function onInteract(Player $player, Item $item, Vector3 $clickPos) : bool{
		if($this->tryFeedFood($player, $item)){
			return true;
		}
		if(!$this->isBaby() and $this->getRiddenByEntity() === null){
			$player->mountEntity($this);
			return true;
		}
		return parent::onInteract($player, $item, $clickPos);
	}

	public function tryFeedFood(?Player $player, Item $item) : bool{
		static $foods = [
			Item::SUGAR => [1, 3],
			Item::WHEAT => [2, 3],
			Item::APPLE => [3, 3],
			Item::GOLDEN_CARROT => [4, 5],
			Item::GOLDEN_APPLE => [10, 10],
			Item::ENCHANTED_GOLDEN_APPLE => [10, 10],
			Item::HAY_BALE => [20, 3],
		];
		$id = $item->getId();
		if(!isset($foods[$id])){
			return false;
		}
		[$heal, $temperBoost] = $foods[$id];
		$didSomething = false;
		if($this->getHealth() < $this->getMaxHealth()){
			$this->setHealth(min($this->getMaxHealth(), $this->getHealth() + $heal));
			$didSomething = true;
		}
		if(!$this->isTamed()){
			$newTemper = $this->increaseTemper($temperBoost);
			$didSomething = true;
			if($newTemper >= 100 || mt_rand(0, 99) < ($temperBoost * 3 + (int) ($newTemper / 3))){
				if($player !== null){
					$this->tameWithPlayer($player);
				}else{
					$this->setTamed(true);
					$this->setTemper(100);
				}
			}
		}elseif($this->isBaby()){
			$didSomething = true;
		}
		if(!$didSomething){
			return false;
		}
		if($player !== null && !$player->isCreative()){
			$item->pop();
		}
		$this->level->broadcastLevelSoundEvent($this, LevelSoundEventPacket::SOUND_EAT, -1, EntityIds::HORSE);
		for($i = 0; $i < 4; ++$i){
			$this->level->addParticle(new HappyVillagerParticle($this->add(mt_rand(-6, 6) / 10.0, 1.2 + mt_rand(0, 5) / 10.0, mt_rand(-6, 6) / 10.0)));
		}
		return true;
	}

	public function getXpDropAmount() : int{
		return mt_rand(1, ($this->isInLove() ? 7 : 3));
	}

	public function getDrops() : array{
		return [
			ItemFactory::get(Item::LEATHER, 0, mt_rand(0, 2))
		];
	}

	public function isSaddled() : bool{
		return $this->getGenericFlag(self::DATA_FLAG_SADDLED);
	}

	public function setSaddled(bool $value = true) : void{
		$this->setGenericFlag(self::DATA_FLAG_SADDLED, $value);
	}

	public function isChested() : bool{
		return $this->getGenericFlag(self::DATA_FLAG_CHESTED);
	}

	public function setChested(bool $value = true) : void{
		$this->setGenericFlag(self::DATA_FLAG_CHESTED, $value);
	}

	public function saveNBT() : void{
		parent::saveNBT();

		$this->namedtag->setByte("Saddled", intval($this->isSaddled()));
		$this->namedtag->setByte("Chested", intval($this->isChested()));
		$this->namedtag->setInt("Temper", $this->temper);
		$this->namedtag->setFloat("HorseMovementSpeed", $this->getMovementSpeed());
		$this->namedtag->setFloat("HorseJumpStrength", $this->getJumpStrength());

		$this->namedtag->setInt("Variant", $this->getVariant());
		$this->namedtag->setInt("MarkVariant", $this->getMarkVariant());
	}

	public function isRearing() : bool{
		return $this->getGenericFlag(self::DATA_FLAG_REARING);
	}

	public function setRearing(bool $value) : void{
		$this->setGenericFlag(self::DATA_FLAG_REARING, $value);
	}

	public function rearUp(bool $playSound = true) : void{
		$this->setRearing(true);
		$this->rearingCounter = 1;

		if($playSound){
			$this->level->broadcastLevelSoundEvent($this, LevelSoundEventPacket::SOUND_MAD, -1, EntityIds::HORSE);
		}
	}

	public function sendAttributes(bool $sendAll = false){
		$entries = $sendAll ? $this->attributeMap->getAll() : $this->attributeMap->needSend();
		if(count($entries) > 0){
			$pk = new UpdateAttributesPacket();
			$pk->entityRuntimeId = $this->id;
			$pk->entries = $entries;

			$this->server->broadcastPacket($this->getViewers(), $pk);

			foreach($entries as $entry){
				$entry->markSynchronized();
			}
		}
	}

	public function moveWithHeading(float $strafe, float $forward){
		$riddenByEntity = $this->getRiddenByEntity();
		if($riddenByEntity instanceof Living and $this->isSaddled()){
			$this->yaw = $riddenByEntity->yaw;
			$this->pitch = $riddenByEntity->pitch / 2;
			$this->headYaw = $this->yawOffset = $this->yaw;

			$strafe = $riddenByEntity->getMoveStrafing() * 0.5;
			$forward = $riddenByEntity->getMoveForward();

			if($forward <= 0){
				$forward *= 0.25;
			}

			if($this->onGround and $this->jumpPower === 0 and $this->isRearing() and !$this->isJumpRearing){
				$strafe = 0;
				$forward = 0;
			}

			if($this->jumpPower > 0 and !$this->isHorseJumping() and $this->onGround){
				$this->motion->y = $this->getJumpStrength() * $this->jumpPower;

				if($this->hasEffect(Effect::JUMP)){
					$this->motion->y += ($this->getEffect(Effect::JUMP)->getAmplifier() + 1) * 0.1;
				}

				$this->setHorseJumping(true);
				$this->onGround = false;

				if($forward > 0){
					$f = sin($this->yaw * M_PI / 180);
					$f1 = cos($this->yaw * M_PI / 180);
					$this->motion->x += (-0.4 * $f * $this->jumpPower);
					$this->motion->z += (0.4 * $f1 * $this->jumpPower);

					$this->level->broadcastLevelSoundEvent($this, LevelSoundEventPacket::SOUND_JUMP, -1, self::NETWORK_ID);
				}

				$this->jumpPower = 0;
			}

			$this->stepHeight = 1.0;
			$this->jumpMovementFactor = $this->getMovementSpeed() * 0.12;

			$this->setAIMoveSpeed($this->getMovementSpeed());
			$prevForward = $this->moveForward;
			$this->moveForward = $forward;

			parent::moveWithHeading($strafe, $forward);
			$this->moveForward = $prevForward;

			if($this->onGround){
				$this->jumpPower = 0;

				$this->setHorseJumping(false);
			}
		}else{
			$this->stepHeight = 0.5;
			$this->jumpMovementFactor = 0.02;

			parent::moveWithHeading($strafe, $forward);
		}
	}

	public function getJumpStrength() : float{
		return $this->attributeMap->getAttribute(Attribute::HORSE_JUMP_STRENGTH)->getValue();
	}

	public function setJumpStrength(float $value) : void{
		$this->attributeMap->getAttribute(Attribute::HORSE_JUMP_STRENGTH)->setValue($value);
	}

	public function throwRider() : void{
		if($this->getRiddenByEntity() !== null){
			$this->getRiddenByEntity()->dismountEntity();
		}
		$this->jumpPower = 0;
		$this->rearingCounter = 0;
	}

	public function canBePushed() : bool{
		return parent::canBePushed() and $this->getRiddenByEntity() === null;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
