<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\entity\passive;

use pocketmine\entity\Attribute;
use pocketmine\entity\Effect;
use pocketmine\entity\Entity;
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
use pocketmine\network\mcpe\protocol\ProtocolInfo;
use pocketmine\network\mcpe\protocol\SetActorDataPacket;
use pocketmine\network\mcpe\protocol\types\entity\PropertySyncData;
use pocketmine\network\mcpe\protocol\UpdateAttributesPacket;
use pocketmine\Player;
use function boolval;
use function count;
use function intval;
use function is_array;
use function max;
use function min;
use function mt_rand;
use function round;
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
	protected int $jumpChargeTicks = 0;
	protected bool $chargingJump = false;
	protected int $lastRiderJumpTick = -100;
	protected bool $immobileBeforeRide = false;
	protected ?float $clientSeatOffsetY = null;

	public function getJumpPower() : float{
		return $this->jumpPower;
	}

	public function setJumpPower(float $jumpPowerIn) : void{
		if($this->isSaddled()){
			if($jumpPowerIn <= 0){
				$this->jumpPower = 0.0;
				return;
			}
			$this->isJumpRearing = true;
			$this->rearUp(false);

			if($jumpPowerIn >= 90){
				$this->jumpPower = 1.0;
			}else{
				$this->jumpPower = 0.42 + 0.58 * ($jumpPowerIn / 90.0);
			}
		}
	}

	public function isChargingJump() : bool{
		return $this->chargingJump;
	}

	public function beginJumpCharge() : void{
		if($this->isSaddled() && $this->onGround && !$this->isHorseJumping()){
			$this->chargingJump = true;
			$this->jumpChargeTicks = 1;
		}
	}

	public function cancelJumpCharge() : void{
		$this->chargingJump = false;
		$this->jumpChargeTicks = 0;
	}

	public function tickJumpCharge(bool $stillHeld) : void{
		if(!$this->chargingJump){
			return;
		}
		if(!$this->isSaddled() || !$this->onGround || $this->isHorseJumping()){
			$this->cancelJumpCharge();
			return;
		}
		if($stillHeld){
			$this->jumpChargeTicks = min(10, $this->jumpChargeTicks + 1);
			return;
		}
		if(($this->server->getTick() - $this->lastRiderJumpTick) > 3){
			$ticks = max(1, $this->jumpChargeTicks);
			$strength = $ticks >= 10 ? 100.0 : (30.0 + (($ticks - 1) * 70.0 / 9.0));
			$this->setJumpPower((float) round($strength));
		}
		$this->cancelJumpCharge();
	}

	public function triggerRiderJump(int $strength) : void{
		if($strength <= 0){
			return;
		}
		$this->lastRiderJumpTick = $this->server->getTick();
		$this->cancelJumpCharge();
		$this->setJumpPower((float) min(100, $strength));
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
			$this->pitch = max(-10.0, min(15.0, $this->pitch));
			$this->headYaw = $this->yawOffset = $this->yaw;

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
		$clientDriven = false;
		if($rider instanceof Player){
			$isModernPredicted = !$rider->isJavaClient() && $rider->getProtocol() >= ProtocolInfo::PROTOCOL_649;
			if($this->chargingJump && !$isModernPredicted){
				$this->tickJumpCharge(true);
			}
			if(!$rider->isAlive() || $rider->closed || $rider->getLevelNonNull() !== $this->getLevelNonNull()){
				$rider->dismountEntity();
			}elseif(!$this->isTamed()){
				$this->cancelJumpCharge();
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
			}elseif($isModernPredicted && $this->isSaddled()){
				// Modern Bedrock >= 1.20.60 drives saddled horses via PlayerAuthInputVehicleInfo; avoid server velocity fighting client prediction.
				$this->cancelJumpCharge();
				$this->jumpPower = 0.0;
				$this->resetMotion();
				$this->yaw = $rider->yaw;
				$this->pitch = max(-10.0, min(15.0, $rider->pitch * 0.25));
				$this->headYaw = $this->yawOffset = $this->yaw;
				$this->sendAttributes();
				$rider->resetFallDistance();
				if($rider->isUnderwater()){
					$this->throwRider();
				}
				$clientDriven = true;
				$drivenUpdate = true;
			}else{
				// Drive ridden horse smoothly on every tick without ambient Mob AI interference.
				$this->moveWithHeading($rider->getMoveStrafing(), $rider->getMoveForward());
				$this->sendAttributes();
				$rider->resetFallDistance();
				if($rider->isUnderwater()){
					$this->throwRider();
				}
				$drivenUpdate = true;
			}
			if(!$clientDriven && $this->getRiddenByEntity() !== null){
				$this->updateRiderPosition();
			}
		}else{
			$this->wildRideTicks = 0;
			$this->clientSeatOffsetY = null;
			$this->cancelJumpCharge();
		}

		if($clientDriven){
			$tickDiff = max(1, $currentTick - (int) $this->lastUpdate);
			$this->lastUpdate = $currentTick;
			$this->entityBaseTick($tickDiff);
			return true;
		}

		return parent::onUpdate($currentTick) || $drivenUpdate;
	}

	public function applyClientPredictedRiderPos(Vector3 $riderPos, float $yaw) : void{
		if($this->clientSeatOffsetY === null){
			$deltaY = $riderPos->y - $this->y;
			$this->clientSeatOffsetY = ($deltaY >= 0.6 && $deltaY <= 2.8) ? $deltaY : 1.1;
		}
		$targetY = $riderPos->y - $this->clientSeatOffsetY;
		if(abs($targetY - $this->y) > 4.0){
			$targetY = $this->y;
		}
		$yaw = fmod($yaw, 360.0);
		if($yaw < 0.0){
			$yaw += 360.0;
		}
		$this->setPositionAndRotation(new Vector3($riderPos->x, $targetY, $riderPos->z), $yaw, $this->pitch);
		$this->headYaw = $this->yawOffset = $this->yaw;
		$this->clientMoveTicks = 0;
		$this->resetMotion();
		$this->lastX = $this->x;
		$this->lastY = $this->y;
		$this->lastZ = $this->z;
		$this->lastYaw = $this->yaw;
		$this->lastPitch = $this->pitch;
		$this->broadcastMovementToNonRiders();
	}

	protected function broadcastMovementToNonRiders() : void{
		$rider = $this->getRiddenByEntity();
		$targets = [];
		foreach($this->hasSpawned as $player){
			if($player !== $rider){
				$targets[] = $player;
			}
		}
		if($targets === []){
			return;
		}
		$pk = new \pocketmine\network\mcpe\protocol\MoveActorAbsolutePacket();
		$pk->entityRuntimeId = $this->id;
		$pk->position = $this->getOffsetPosition($this);
		$pk->pitch = $this->pitch;
		$pk->yaw = $this->yaw;
		$pk->headYaw = $this->headYaw ?? $this->yaw;
		if($this->onGround){
			$pk->flags |= \pocketmine\network\mcpe\protocol\MoveActorAbsolutePacket::FLAG_GROUND;
		}
		$this->server->broadcastPacket($targets, $pk);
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
		if(!empty($this->hasSpawned)){
			$this->sendData($this->getViewers());
		}
		$this->sendAttributes(true);
	}

	public function onBehaviorUpdate() : bool{
		if($this->getRiddenByEntity() !== null){
			$this->pitch = max(-15.0, min(18.0, $this->pitch));
			$this->bodyHelper->onUpdate();
			return false;
		}
		$hasUpdate = parent::onBehaviorUpdate();
		$this->pitch = max(-15.0, min(18.0, $this->pitch));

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
		if(!empty($this->hasSpawned)){
			$this->sendData($this->getViewers());
		}
	}

	public function isChested() : bool{
		return $this->getGenericFlag(self::DATA_FLAG_CHESTED);
	}

	public function setChested(bool $value = true) : void{
		$this->setGenericFlag(self::DATA_FLAG_CHESTED, $value);
		if(!empty($this->hasSpawned)){
			$this->sendData($this->getViewers());
		}
	}

	protected function getLegacyHorseType() : int{
		return 0;
	}

	protected function buildLegacyHorseFlags() : int{
		$flags = 0;
		if($this->isTamed()){
			$flags |= 0x02;
		}
		if($this->isSaddled()){
			$flags |= 0x04;
		}
		if($this->isChested()){
			$flags |= 0x08;
		}
		if($this->getGenericFlag(self::DATA_FLAG_EATING)){
			$flags |= 0x20;
		}
		if($this->isRearing()){
			$flags |= 0x40;
		}
		return $flags;
	}

	protected function getMetadataForProtocol(array $metadata, int $protocol) : array{
		if($this->getRiddenByEntity() !== null && isset($metadata[self::DATA_FLAGS])){
			$metadata[self::DATA_FLAGS][1] = ((int) $metadata[self::DATA_FLAGS][1]) & ~(1 << self::DATA_FLAG_IMMOBILE);
		}
		if($protocol >= ProtocolInfo::PROTOCOL_90){
			return $metadata;
		}
		if(isset($metadata[self::DATA_FLAGS]) || isset($metadata[self::DATA_OWNER_EID]) || isset($metadata[self::DATA_CONTAINER_TYPE]) || isset($metadata[self::DATA_PLAYER_FLAGS])){
			$metadata[self::DATA_PLAYER_FLAGS] = [self::DATA_TYPE_INT, $this->buildLegacyHorseFlags()];
			$metadata[self::DATA_SWELL] = [self::DATA_TYPE_BYTE, $this->getLegacyHorseType()];
		}
		unset($metadata[self::DATA_OWNER_EID]);
		if(isset($metadata[self::DATA_VARIANT]) || isset($metadata[self::DATA_MARK_VARIANT])){
			$metadata[self::DATA_BOAT_COLOR] = [self::DATA_TYPE_INT, ($this->getVariant() & 0xFF) | (($this->getMarkVariant() & 0xFF) << 8)];
			unset($metadata[self::DATA_VARIANT], $metadata[self::DATA_MARK_VARIANT]);
		}
		return $metadata;
	}

	protected function sendSpawnPacket(Player $player){
		parent::sendSpawnPacket($player);

		if($player->getProtocol() < ProtocolInfo::PROTOCOL_90){
			$this->sendData([$player], $this->propertyManager->getAll());
			$this->sendAttributesToTargets([$player], true);
		}
	}

	public function sendData($player, ?array $data = null) : void{
		if(!is_array($player)){
			$player = [$player];
		}

		$raw = $data ?? $this->propertyManager->getAll();
		foreach($player as $p){
			if($p === $this){
				continue;
			}
			$translated = $this->getMetadataForProtocol($raw, $p->getProtocol());
			if(empty($translated)){
				continue;
			}
			$pk = new SetActorDataPacket();
			$pk->entityRuntimeId = $this->getId();
			$pk->metadata = $translated;
			$pk->syncedProperties = new PropertySyncData([], []);
			$p->dataPacket($pk);
		}
	}

	public function onRiderMount(Entity $entity) : void{
		$this->cancelJumpCharge();
		$this->jumpPower = 0.0;
		$this->lastRiderJumpTick = -100;
		$this->clientSeatOffsetY = null;
		$this->immobileBeforeRide = $this->isImmobile();
		if($this->immobileBeforeRide){
			$this->setImmobile(false);
		}
		$this->setGenericFlag(self::DATA_FLAG_WASD_CONTROLLED, true);
		if($this->isSaddled()){
			$this->setGenericFlag(self::DATA_FLAG_CAN_POWER_JUMP, true);
		}
		$this->pitch = 0.0;
		$this->headYaw = $this->yawOffset = $this->yaw;

		$targets = $this->getViewers();
		if($entity instanceof Player && !isset($targets[$entity->getLoaderId()])){
			$targets[$entity->getLoaderId()] = $entity;
		}
		$this->sendData($targets);
		$this->sendAttributesToTargets($targets, true);
	}

	public function onRiderLeave(Entity $entity) : void{
		$this->cancelJumpCharge();
		$this->jumpPower = 0.0;
		$this->clientMoveTicks = 0;
		$this->clientSeatOffsetY = null;
		$this->motion->x = 0.0;
		$this->motion->z = 0.0;
		$this->pitch = 0.0;
		$this->headYaw = $this->yawOffset = $this->yaw;
		if($this->immobileBeforeRide && !($this->server->mobAiEnabled ?? false)){
			$this->setImmobile(true);
		}
		$this->immobileBeforeRide = false;

		$targets = $this->getViewers();
		$this->sendData($targets);
		$this->broadcastMovement(false);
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
		$this->sendAttributesToTargets($this->getViewers(), $sendAll);
	}

	/**
	 * @param Player[] $targets
	 */
	protected function sendAttributesToTargets(array $targets, bool $sendAll = false) : void{
		if(empty($targets)){
			return;
		}
		$entries = $sendAll ? $this->attributeMap->getAll() : $this->attributeMap->needSend();
		if(count($entries) > 0){
			$pk = new UpdateAttributesPacket();
			$pk->entityRuntimeId = $this->id;
			$pk->entries = $entries;

			$this->server->broadcastPacket($targets, $pk);

			if($targets === $this->getViewers() || count($targets) >= count($this->getViewers())){
				foreach($entries as $entry){
					$entry->markSynchronized();
				}
			}
		}
	}

	public function moveWithHeading(float $strafe, float $forward){
		$riddenByEntity = $this->getRiddenByEntity();
		if($riddenByEntity instanceof Living and $this->isSaddled()){
			$this->yaw = $riddenByEntity->yaw;
			$this->pitch = max(-10.0, min(15.0, $riddenByEntity->pitch * 0.25));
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
				}

				$this->level->broadcastLevelSoundEvent($this, LevelSoundEventPacket::SOUND_JUMP, -1, self::NETWORK_ID);
				$this->jumpPower = 0;
			}

			$rider = $this->getRiddenByEntity();
			$baseSpeed = $this->getMovementSpeed();
			// Server-driven legacy riding amplifies moveFlying by ground friction; scale down to vanilla gallop speed.
			if($rider instanceof Player && !$rider->isJavaClient() && $rider->getProtocol() < ProtocolInfo::PROTOCOL_649){
				$baseSpeed *= 0.50;
			}

			$this->stepHeight = 1.0;
			$this->jumpMovementFactor = $baseSpeed * 0.12;

			$this->setAIMoveSpeed($baseSpeed);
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
	}

	public function canBePushed() : bool{
		return parent::canBePushed() and $this->getRiddenByEntity() === null;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
