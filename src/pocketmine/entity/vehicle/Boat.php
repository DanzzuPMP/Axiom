<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\entity\vehicle;

use pocketmine\block\Water;
use pocketmine\entity\Entity;
use pocketmine\entity\Vehicle;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\item\Item;
use pocketmine\item\ItemFactory;
use pocketmine\math\AxisAlignedBB;
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\protocol\ActorEventPacket;
use pocketmine\network\mcpe\protocol\ProtocolInfo;
use pocketmine\network\mcpe\protocol\SetActorLinkPacket;
use pocketmine\network\mcpe\protocol\types\EntityLink;
use pocketmine\Player;

class Boat extends Vehicle{
	public const NETWORK_ID = self::BOAT;

	public const TAG_VARIANT = "Variant";

	public $height = 0.455;
	public $width = 1.4;

	protected $boatPos;
	protected $boatYaw = 0.0;
	protected $boatPitch = 0.0;
	protected $velocity;

	protected $clientMoveTicks = 0;
	protected ?float $clientSeatOffsetY = null;

	protected function initEntity() : void{
		$this->setMaxHealth(40);
		$this->setGenericFlag(self::DATA_FLAG_STACKABLE, true);
		$this->setImmobile(false);

		$this->setBoatType($this->namedtag->getInt(self::TAG_VARIANT, 0));
		$this->setHurtDirection(1);
		$this->setHurtTime(0);

		$this->getDataPropertyManager()->setByte(self::DATA_CONTROLLING_RIDER_SEAT_NUMBER, 0);
		$this->getDataPropertyManager()->setByte(self::DATA_IS_BUOYANT, 1);
		$this->getDataPropertyManager()->setString(self::DATA_BUOYANCY, "{\"apply_gravity\":true,\"base_buoyancy\":1.0,\"big_wave_probability\":0.02999999932944775,\"big_wave_speed\":10.0,\"drag_down_on_buoyancy_removed\":0.0,\"liquid_blocks\":[\"minecraft:water\",\"minecraft:flowing_water\"],\"simulate_waves\":true}");

		$this->velocity = new Vector3();

		parent::initEntity();
	}

	public function getRiderSeatPosition(int $seatNumber = 0) : Vector3{
		return new Vector3($seatNumber * 0.2, 0, 0);
	}

	public function getMountedYOffset() : float{
		return -0.2;
	}

	public function getBoatType() : int{
		return $this->propertyManager->getInt(self::DATA_VARIANT);
	}

	public function setBoatType(int $boatType) : void{
		$this->propertyManager->setInt(self::DATA_VARIANT, $boatType);
	}

	public function setClientPositionAndRotation(Vector3 $pos, float $yaw, float $pitch, int $clientMoveTicks, bool $immediate) : void{
		$riddenByEntity = $this->getRiddenByEntity();
		$yaw = fmod($yaw, 360.0);
		if($yaw < 0.0){
			$yaw += 360.0;
		}

		if($riddenByEntity !== null){
			$targetPos = $pos;
			if($immediate){
				if($this->clientSeatOffsetY === null){
					$deltaY = $pos->y - $this->y;
					$this->clientSeatOffsetY = ($deltaY >= 0.4 && $deltaY <= 2.4) ? $deltaY : 0.0;
				}
				$targetPos = new Vector3($pos->x, $pos->y - $this->clientSeatOffsetY, $pos->z);
			}
			$surfaceY = $this->findWaterSurfaceY((float) $targetPos->x, (float) $targetPos->y, (float) $targetPos->z);
			if($surfaceY !== null && $targetPos->y < $surfaceY){
				$targetPos = new Vector3($targetPos->x, $surfaceY, $targetPos->z);
			}
			$this->setPositionAndRotation($targetPos, $yaw, $pitch);
			$this->clientMoveTicks = 0;
			$this->resetMotion();
			$this->velocity->setComponents(0, 0, 0);
			$this->lastX = $this->x;
			$this->lastY = $this->y;
			$this->lastZ = $this->z;
			$this->lastYaw = $this->yaw;
			$this->lastPitch = $this->pitch;
			$this->broadcastMovementToNonRiders($riddenByEntity);
			return;
		}

		$this->clientMoveTicks = $clientMoveTicks + 5;
		$this->boatPos = $pos;
		$this->boatYaw = $yaw;
		$this->boatPitch = $pitch;
		$this->motion = $this->velocity;
	}

	protected function findWaterSurfaceY(float $x, float $y, float $z) : ?float{
		if($this->level === null || $this->level->isClosed()){
			return null;
		}
		$bx = (int) floor($x);
		$bz = (int) floor($z);
		$baseY = (int) floor($y);
		$topY = min(255, $baseY + 16);
		$minY = max(0, $baseY - 1);
		for($cy = $topY; $cy >= $minY; --$cy){
			if($this->level->getBlockAt($bx, $cy, $bz) instanceof Water){
				if(!($this->level->getBlockAt($bx, $cy + 1, $bz) instanceof Water)){
					return $cy + 0.85;
				}
			}
		}
		return null;
	}

	protected function broadcastMovementToNonRiders(Entity $rider) : void{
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

	public function onRiderMount(Entity $entity) : void{
		$this->clientSeatOffsetY = null;
		$this->resetMotion();
		$this->velocity->setComponents(0, 0, 0);
		$surfaceY = $this->findWaterSurfaceY((float) $this->x, (float) $this->y, (float) $this->z);
		if($surfaceY !== null && $this->y < $surfaceY){
			$this->setPosition(new Vector3($this->x, $surfaceY, $this->z));
		}
		$entity->getDataPropertyManager()->setByte(self::DATA_RIDER_ROTATION_LOCKED, 1);
		$entity->getDataPropertyManager()->setFloat(self::DATA_RIDER_MAX_ROTATION, 90.0);
		$entity->getDataPropertyManager()->setFloat(self::DATA_RIDER_MIN_ROTATION, -90.0);
		$entity->getDataPropertyManager()->setFloat(self::DATA_RIDER_SEAT_ROTATION_OFFSET, -90.0);
	}

	public function onRiderLeave(Entity $entity) : void{
		$this->clientSeatOffsetY = null;
		$this->resetMotion();
		$this->velocity->setComponents(0, 0, 0);
		$entity->getDataPropertyManager()->setByte(self::DATA_RIDER_ROTATION_LOCKED, 0);
		$entity->getDataPropertyManager()->setFloat(self::DATA_RIDER_MAX_ROTATION, 360.0);
		$entity->getDataPropertyManager()->setFloat(self::DATA_RIDER_MIN_ROTATION, 0.0);
		$entity->getDataPropertyManager()->setFloat(self::DATA_RIDER_SEAT_ROTATION_OFFSET, 0.0);
	}

	public function setClientMotion(Vector3 $motion) : void{
		$this->velocity = $motion;
	}

	public function saveNBT() : void{
		parent::saveNBT();

		$this->namedtag->setInt(self::TAG_VARIANT, $this->getBoatType());
	}

	public function attack(EntityDamageEvent $source) : void{
		$source->setBaseDamage($source->getBaseDamage() * 10);

		parent::attack($source);

		if(!$source->isCancelled() and $source instanceof EntityDamageByEntityEvent){
			$damager = $source->getDamager();

			$this->setHurtTime(10);
			$this->setHurtDirection(-$this->getHurtDirection());
			$this->broadcastEntityEvent(ActorEventPacket::HURT_ANIMATION);

			$flag = ($damager instanceof Player and $damager->isCreative());
			if($flag or $this->getHealth() <= 0){
				$this->kill();

				$this->level->dropItem($this, ItemFactory::get(Item::BOAT, $this->getBoatType()));
			}
		}
	}

	public function onUpdate(int $currentTick) : bool{
		if($this->closed) return false;

		$tickDiff = $currentTick - $this->lastUpdate;
		if($tickDiff <= 0 and !$this->justCreated){
			return true;
		}

		if($this->getHurtTime() > 0){
			$this->setHurtTime($this->getHurtTime() - 1);
		}

		if($this->getHealth() < 40 and $this->isAlive()){
			$this->setHealth($this->getHealth() + 1);
		}

		$waterCount = 0;
		$bb = $this->getBoundingBox();

		for($j = 0; $j < 5; ++$j){
			$d1 = $bb->minY + ($bb->maxY - $bb->minY) * $j / 5 - 0.125;
			$d3 = $bb->minY + ($bb->maxY - $bb->minY) * ($j + 1) / 5 - 0.125;

			$bb2 = new AxisAlignedBB($bb->minX, $d1, $bb->minZ, $bb->maxX, $d3, $bb->maxZ);

			if($this->level->isLiquidInBoundingBox($bb2, new Water())){
				$waterCount += 0.2;
			}
		}

		if($this->getRiddenByEntity() !== null){
			if($this->clientMoveTicks > 0){
				$newPos = $this->add(($this->boatPos->subtract($this))->divide($this->clientMoveTicks));
				$newYaw = $this->yaw + ($this->boatYaw - $this->yaw) / $this->clientMoveTicks;
				$newPitch = $this->pitch + ($this->boatPitch - $this->pitch) / $this->clientMoveTicks;

				$this->setPositionAndRotation($newPos, $newYaw, $newPitch);

				$this->clientMoveTicks--;

				
				
				if($this->ticksLived % 100 === 0){
					$this->broadcastLink($this->getRiddenByEntity());
				}
			}else{
				$rider = $this->getRiddenByEntity();
				if($rider instanceof Player && !$rider->isJavaClient() && $rider->getProtocol() < ProtocolInfo::PROTOCOL_649){
					// Legacy clients (<1.20.60, incl. 0.15.10) steer boats via PlayerInputPacket.
					$strafe = (float) $rider->getMoveStrafing();
					$forward = (float) $rider->getMoveForward();
					if(abs($strafe) > 0.05){
						$this->yaw = fmod($this->yaw - $strafe * 4.2 + 360.0, 360.0);
					}
					if(abs($forward) > 0.05){
						$rad = deg2rad($this->yaw);
						$dirX = -sin($rad);
						$dirZ = cos($rad);
						$accel = ($waterCount > 0 ? 0.055 : 0.015) * ($forward > 0 ? $forward : $forward * 0.65);
						$this->motion->x += $dirX * $accel;
						$this->motion->z += $dirZ * $accel;
					}
					$maxHoriz = $waterCount > 0 ? 0.42 : 0.16;
					$horizSq = $this->motion->x * $this->motion->x + $this->motion->z * $this->motion->z;
					if($horizSq > $maxHoriz * $maxHoriz){
						$scale = $maxHoriz / sqrt($horizSq);
						$this->motion->x *= $scale;
						$this->motion->z *= $scale;
					}
				}
				if($this->onGround){
					$this->motion = $this->motion->multiply(0.5);
				}

				$this->motion->x *= 0.99;
				$this->motion->y *= 0.95;
				$this->motion->z *= 0.99;
			}
		}

		$surfaceY = $this->findWaterSurfaceY((float) $this->x, (float) $this->y, (float) $this->z);
		$rider = $this->getRiddenByEntity();
		if($rider instanceof Player && ($rider->isJavaClient() || $rider->getProtocol() >= ProtocolInfo::PROTOCOL_649)){
			if($surfaceY !== null && $this->y < $surfaceY){
				$this->setPosition(new Vector3($this->x, $surfaceY, $this->z));
			}
			$this->resetMotion();
			$this->lastUpdate = $currentTick;
			return $this->entityBaseTick($tickDiff);
		}

		if($surfaceY !== null){
			$dy = $surfaceY - $this->y;
			if(abs($dy) <= 0.06){
				$this->y = $surfaceY;
				$this->motion->y = 0.0;
			}else{
				$this->motion->y = max(-0.18, min(0.18, $dy * 0.45));
			}
		}elseif($waterCount < 1){
			$this->motion->y += 0.04 * ($waterCount * 2 - 1);
		}else{
			if($this->motion->y < 0){
				$this->motion->y /= 2;
			}

			$this->motion->y += 0.007;
		}

		$this->move($this->motion->x, $this->motion->y, $this->motion->z);

    	$this->motion->x *= 0.99;
    	$this->motion->y *= 0.95;
    	$this->motion->z *= 0.99;

		return parent::onUpdate($currentTick);
	}

	protected function onMovementUpdate() : void{
		if($this->onGround and $this->clientMoveTicks === 0){
			$this->motion = $this->motion->multiply(0.5);
		}

		$this->checkMotion();

		if($this->motion->x != 0 or $this->motion->y != 0 or $this->motion->z != 0){
			$this->move($this->motion->x, $this->motion->y, $this->motion->z);
		}

		$this->motion->x *= 0.99;
		$this->motion->y *= 0.95;
		$this->motion->z *= 0.99;
	}

	public function getSeatCount() : int{
		return 2;
	}

	public function setPaddleTimeLeft(float $value) : void{
		$this->propertyManager->setFloat(self::DATA_PADDLE_TIME_LEFT, $value);
	}

	public function getPaddleTimeLeft() : float{
		return $this->propertyManager->getFloat(self::DATA_PADDLE_TIME_LEFT) ?? 0.0;
	}

	public function setPaddleTimeRight(float $value) : void{
		$this->propertyManager->setFloat(self::DATA_PADDLE_TIME_RIGHT, $value);
	}

	public function getPaddleTimeRight() : float{
		return $this->propertyManager->getFloat(self::DATA_PADDLE_TIME_RIGHT) ?? 0.0;
	}

	protected function broadcastLink(Player $player = null, int $type = EntityLink::TYPE_RIDER) : void{
		foreach($this->getViewers() as $viewer){
			if(!isset($viewer->getViewers()[$player->getLoaderId()])){
				$player->spawnTo($viewer);
			}
			$pk = new SetActorLinkPacket();
			$pk->link = new EntityLink($this->getId(), $player->getId(), $type, false, true);
			$viewer->sendDataPacket($pk);
		}
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
