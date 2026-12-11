<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\entity\vehicle;

use pocketmine\block\BaseRail;
use pocketmine\block\Block;
use pocketmine\block\BlockIds;
use pocketmine\block\PoweredRail;
use pocketmine\block\Rail;
use pocketmine\entity\Entity;
use pocketmine\entity\Living;
use pocketmine\entity\Vehicle;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\item\Item;
use pocketmine\item\ItemFactory;
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\protocol\ActorEventPacket;
use pocketmine\network\mcpe\protocol\AddActorPacket;
use pocketmine\network\mcpe\protocol\MoveActorAbsolutePacket;
use pocketmine\network\mcpe\protocol\ProtocolInfo;
use pocketmine\network\mcpe\protocol\types\EntityLink;
use pocketmine\network\mcpe\protocol\types\entity\PropertySyncData;
use pocketmine\Player;
use function abs;
use function atan2;
use function cos;
use function floor;
use function max;
use function min;
use function sin;
use function sqrt;
use const M_PI;

class Minecart extends Vehicle{
	public const NETWORK_ID = self::MINECART;

	public $height = 0.7;
	public $width = 0.98;

	protected $gravity = 0.04;
	protected $drag = 0.05;

	private const LEGACY_Y_OFFSET = 0.35;
	private const MAX_RAIL_SPEED = 0.4;

	protected function initEntity() : void{
		$this->setMaxHealth(6);
		$this->setHealth(6);
		$this->setHurtDirection(1);
		$this->setHurtTime(0);
		$this->setGenericFlag(self::DATA_FLAG_STACKABLE, true);
		$this->getDataPropertyManager()->setByte(self::DATA_CONTROLLING_RIDER_SEAT_NUMBER, 0);

		parent::initEntity();
	}

	public function getRiderSeatPosition(int $seatNumber = 0) : Vector3{
		return new Vector3($seatNumber * 0.8, 0.25, 0);
	}

	public function getMountedYOffset() : float{
		return 0.25;
	}

	public function setClientPositionAndRotation(Vector3 $pos, float $yaw, float $pitch, int $clientMoveTicks, bool $immediate) : void{
		// Server-authoritative rail movement drives Minecart position & momentum cleanly.
	}

	protected function sendSpawnPacket(Player $player){
		$pk = new AddActorPacket();
		$pk->entityRuntimeId = $this->getId();
		$pk->type = static::NETWORK_ID;
		$yLift = (!$player->isJavaClient() && $player->getProtocol() < ProtocolInfo::PROTOCOL_90) ? self::LEGACY_Y_OFFSET : 0.0;
		$pk->position = new Vector3($this->x, $this->y + $yLift, $this->z);
		$pk->motion = $this->getMotion();
		$pk->yaw = $this->yaw;
		$pk->headYaw = $this->headYaw ?? $this->yaw;
		$pk->bodyYaw = $this->yaw;
		$pk->pitch = $this->pitch;
		$pk->attributes = $this->attributeMap->getAll();
		$pk->metadata = $this->propertyManager->getAll();
		$pk->syncedProperties = new PropertySyncData([], []);

		if(!empty($this->passengers)){
			foreach($this->getPassengers() as $passenger){
				$passenger->spawnTo($player);
			}
			$pk->links = array_map(function(int $entityId){
				return new EntityLink($this->getId(), $entityId, EntityLink::TYPE_RIDER, true, false);
			}, $this->passengers);
		}

		$player->dataPacket($pk);
	}

	protected function broadcastMovement(bool $teleport = false) : void{
		$basePk = new MoveActorAbsolutePacket();
		$basePk->entityRuntimeId = $this->id;
		$basePk->pitch = $this->pitch;
		$basePk->yaw = $this->yaw;
		$basePk->headYaw = $this->headYaw ?? $this->yaw;
		if($teleport){
			$basePk->flags |= MoveActorAbsolutePacket::FLAG_TELEPORT;
		}
		if($this->onGround){
			$basePk->flags |= MoveActorAbsolutePacket::FLAG_GROUND;
		}

		$modernViewers = [];
		$legacyViewers = [];
		foreach($this->getViewers() as $viewer){
			if(!$viewer->isJavaClient() && $viewer->getProtocol() < ProtocolInfo::PROTOCOL_90){
				$legacyViewers[] = $viewer;
			}else{
				$modernViewers[] = $viewer;
			}
		}

		if(!empty($modernViewers)){
			$pk = clone $basePk;
			$pk->position = $this->getOffsetPosition($this);
			$this->server->broadcastPacket($modernViewers, $pk);
		}
		if(!empty($legacyViewers)){
			$pkLegacy = clone $basePk;
			$offset = $this->getOffsetPosition($this);
			$pkLegacy->position = new Vector3($offset->x, $offset->y + self::LEGACY_Y_OFFSET, $offset->z);
			$this->server->broadcastPacket($legacyViewers, $pkLegacy);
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

	private function findCurrentRail() : ?BaseRail{
		$fx = (int) floor($this->x);
		$fy = (int) floor($this->y);
		$fz = (int) floor($this->z);
		$b = $this->level->getBlockAt($fx, $fy, $fz);
		if($b instanceof BaseRail){
			return $b;
		}
		$below = $this->level->getBlockAt($fx, $fy - 1, $fz);
		if($below instanceof BaseRail){
			return $below;
		}
		$above = $this->level->getBlockAt($fx, $fy + 1, $fz);
		if($above instanceof BaseRail){
			return $above;
		}
		return null;
	}

	/**
	 * @return array{0: int, 1: int, 2: int, 3: int} [exit1dx, exit1dz, exit2dx, exit2dz]
	 */
	private static function railEndpoints(int $dirMeta) : array{
		switch($dirMeta){
			case 0: // N-S
			case 4: // Asc N
			case 5: // Asc S
				return [0, -1, 0, 1];
			case 1: // E-W
			case 2: // Asc E
			case 3: // Asc W
				return [-1, 0, 1, 0];
			case 6: // Curve S-E
				return [0, 1, 1, 0];
			case 7: // Curve S-W
				return [0, 1, -1, 0];
			case 8: // Curve N-W
				return [0, -1, -1, 0];
			case 9: // Curve N-E
				return [0, -1, 1, 0];
			default:
				return [0, -1, 0, 1];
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

		$hasUpdate = false;
		$rail = $this->findCurrentRail();

		if($rail !== null){
			$meta = $rail instanceof Rail ? ($rail->getDamage() & 0x0f) : ($rail->getDamage() & 0x07);
			[$e1x, $e1z, $e2x, $e2z] = self::railEndpoints($meta);

			// 1. Entity collision bump push
			foreach($this->level->getNearbyEntities($this->boundingBox->expandedCopy(0.2, 0.0, 0.2), $this) as $other){
				if($other === $this->getRiddenByEntity() || !($other instanceof Living)){
					continue;
				}
				$dx = $this->x - $other->x;
				$dz = $this->z - $other->z;
				$d2 = $dx * $dx + $dz * $dz;
				if($d2 >= 0.0001 && $d2 < 0.85){
					$d = sqrt($d2);
					$this->motion->x += ($dx / $d) * 0.08;
					$this->motion->z += ($dz / $d) * 0.08;
				}
			}

			// 2. Rider directional push (capped for normal unpowered rails so PoweredRail remains distinctly fast)
			$rider = $this->getRiddenByEntity();
			if($rider instanceof Player){
				$fwd = $rider->getMoveForward();
				$curHoriz = sqrt($this->motion->x * $this->motion->x + $this->motion->z * $this->motion->z);
				if(abs($fwd) > 0.05 && $curHoriz < 0.20){
					$lookX = -sin($rider->yaw * M_PI / 180.0);
					$lookZ = cos($rider->yaw * M_PI / 180.0);
					$push = ($fwd > 0 ? 1.0 : -0.6) * 0.014;
					$this->motion->x += $lookX * $push;
					$this->motion->z += $lookZ * $push;
				}
			}

			// 3. Slope gravity assist (2=AscE, 3=AscW, 4=AscN, 5=AscS)
			$slopeBoost = 0.032;
			if($meta === BaseRail::ASCENDING_EAST){
				$this->motion->x -= $slopeBoost;
			}elseif($meta === BaseRail::ASCENDING_WEST){
				$this->motion->x += $slopeBoost;
			}elseif($meta === BaseRail::ASCENDING_NORTH){
				$this->motion->z += $slopeBoost;
			}elseif($meta === BaseRail::ASCENDING_SOUTH){
				$this->motion->z -= $slopeBoost;
			}

			// 4. Powered Rail acceleration / brake
			if($rail instanceof PoweredRail){
				$isPowered = ($rail->getDamage() & 0x08) !== 0;
				$speed = sqrt($this->motion->x * $this->motion->x + $this->motion->z * $this->motion->z);
				if($isPowered){
					if($speed > 0.01){
						$this->motion->x += ($this->motion->x / $speed) * 0.06;
						$this->motion->z += ($this->motion->z / $speed) * 0.06;
					}else{
						// Stopped on powered rail: launch away from adjacent solid stopper block
						$b1 = $this->level->getBlockAt($rail->x + $e1x, $rail->y, $rail->z + $e1z);
						$b2 = $this->level->getBlockAt($rail->x + $e2x, $rail->y, $rail->z + $e2z);
						if($b1->isSolid() && !$b2->isSolid()){
							$this->motion->x = $e2x * 0.08;
							$this->motion->z = $e2z * 0.08;
						}elseif($b2->isSolid() && !$b1->isSolid()){
							$this->motion->x = $e1x * 0.08;
							$this->motion->z = $e1z * 0.08;
						}
					}
				}else{
					$this->motion->x *= 0.5;
					$this->motion->z *= 0.5;
				}
			}

			// 5. Project velocity along the current rail tangent & gently snap to centerline
			$tileCx = $rail->x + 0.5;
			$tileCz = $rail->z + 0.5;
			if($meta <= 5){
				// Straight or sloped rail: tangent vec = (e2 - e1) normalized
				$tx = (float) ($e2x - $e1x);
				$tz = (float) ($e2z - $e1z);
				$tLen = sqrt($tx * $tx + $tz * $tz);
				if($tLen > 0){
					$tx /= $tLen;
					$tz /= $tLen;
					$proj = $this->motion->x * $tx + $this->motion->z * $tz;
					$this->motion->x = $proj * $tx;
					$this->motion->z = $proj * $tz;
				}
				if(abs($e1x - $e2x) < 0.1){
					// N-S track -> center X
					$this->x += ($tileCx - $this->x) * 0.4;
				}else{
					// E-W track -> center Z
					$this->z += ($tileCz - $this->z) * 0.4;
				}
			}else{
				// Curved corner rail: align smoothly from incoming endpoint into outgoing endpoint without overshooting
				$speed = sqrt($this->motion->x * $this->motion->x + $this->motion->z * $this->motion->z);
				if($speed > 0.002){
					$relX = $this->x - $tileCx;
					$relZ = $this->z - $tileCz;
					$dot1 = $this->motion->x * $e1x + $this->motion->z * $e1z;
					$dot2 = $this->motion->x * $e2x + $this->motion->z * $e2z;
					if(abs($dot1 - $dot2) > 0.0005){
						[$inX, $inZ, $outX, $outZ] = ($dot2 > $dot1) ? [$e1x, $e1z, $e2x, $e2z] : [$e2x, $e2z, $e1x, $e1z];
					}else{
						$d1 = $relX * $e1x + $relZ * $e1z;
						$d2 = $relX * $e2x + $relZ * $e2z;
						[$inX, $inZ, $outX, $outZ] = ($d1 >= $d2) ? [$e1x, $e1z, $e2x, $e2z] : [$e2x, $e2z, $e1x, $e1z];
					}

					$inDot = $relX * $inX + $relZ * $inZ;
					$outDot = $relX * $outX + $relZ * $outZ;
					$t = $inDot > 0.05
						? max(0.0, min(0.5, 0.5 - $inDot))
						: min(1.0, 0.5 + max(0.0, $outDot));
					$tx = (1.0 - $t) * (-$inX) + $t * $outX;
					$tz = (1.0 - $t) * (-$inZ) + $t * $outZ;
					$tLen = sqrt($tx * $tx + $tz * $tz);
					if($tLen > 0.0001){
						$this->motion->x = ($tx / $tLen) * $speed;
						$this->motion->z = ($tz / $tLen) * $speed;
					}
					// Clamp off-axis drift inside corner tile so cart stays centered on rails
					if($inDot <= 0.0){
						if($inX !== 0){
							$this->x += ($tileCx - $this->x) * 0.55;
						}else{
							$this->z += ($tileCz - $this->z) * 0.55;
						}
					}
				}
			}

			// Clamp max horizontal rail speed
			$hSpeed = sqrt($this->motion->x * $this->motion->x + $this->motion->z * $this->motion->z);
			if($hSpeed > self::MAX_RAIL_SPEED){
				$scale = self::MAX_RAIL_SPEED / $hSpeed;
				$this->motion->x *= $scale;
				$this->motion->z *= $scale;
				$hSpeed = self::MAX_RAIL_SPEED;
			}

			// Sub-step horizontal move (<= 0.20 blocks/step) so curved corners and tile transitions never overshoot
			$steps = max(1, (int) ceil($hSpeed / 0.20));
			$stepX = $this->motion->x / $steps;
			$stepZ = $this->motion->z / $steps;
			$nextX = $this->x;
			$nextZ = $this->z;
			$targetY = $this->y;
			for($s = 0; $s < $steps; ++$s){
				$candX = $nextX + $stepX;
				$candZ = $nextZ + $stepZ;
				$curRail = $this->level->getBlockAt((int) floor($candX), (int) floor($targetY), (int) floor($candZ));
				if(!($curRail instanceof BaseRail)){
					$belowRail = $this->level->getBlockAt((int) floor($candX), (int) floor($targetY) - 1, (int) floor($candZ));
					if($belowRail instanceof BaseRail){
						$curRail = $belowRail;
					}else{
						$aboveRail = $this->level->getBlockAt((int) floor($candX), (int) floor($targetY) + 1, (int) floor($candZ));
						if($aboveRail instanceof BaseRail){
							$curRail = $aboveRail;
						}
					}
				}
				if($curRail instanceof BaseRail){
					$rMeta = $curRail instanceof Rail ? ($curRail->getDamage() & 0x0f) : ($curRail->getDamage() & 0x07);
					if($rMeta >= 6){
						[$ce1x, $ce1z, $ce2x, $ce2z] = self::railEndpoints($rMeta);
						$cCx = $curRail->x + 0.5;
						$cCz = $curRail->z + 0.5;
						$cd1 = $stepX * $ce1x + $stepZ * $ce1z;
						$cd2 = $stepX * $ce2x + $stepZ * $ce2z;
						[$ciX, $ciZ, $coX, $coZ] = ($cd2 >= $cd1) ? [$ce1x, $ce1z, $ce2x, $ce2z] : [$ce2x, $ce2z, $ce1x, $ce1z];
						$cInDot = ($candX - $cCx) * $ciX + ($candZ - $cCz) * $ciZ;
						if($cInDot < -0.05){
							if($ciX !== 0){
								$candX = $cCx;
							}else{
								$candZ = $cCz;
							}
							$sp = sqrt($this->motion->x * $this->motion->x + $this->motion->z * $this->motion->z);
							$this->motion->x = $coX * $sp;
							$this->motion->z = $coZ * $sp;
							$stepX = $this->motion->x / $steps;
							$stepZ = $this->motion->z / $steps;
						}
					}
					$nextX = $candX;
					$nextZ = $candZ;
					$targetY = $curRail->y + 0.0625;
					if($rMeta === BaseRail::ASCENDING_EAST){
						$targetY = $curRail->y + 0.0625 + max(0.0, min(1.0, $nextX - $curRail->x));
					}elseif($rMeta === BaseRail::ASCENDING_WEST){
						$targetY = $curRail->y + 0.0625 + max(0.0, min(1.0, 1.0 - ($nextX - $curRail->x)));
					}elseif($rMeta === BaseRail::ASCENDING_SOUTH){
						$targetY = $curRail->y + 0.0625 + max(0.0, min(1.0, $nextZ - $curRail->z));
					}elseif($rMeta === BaseRail::ASCENDING_NORTH){
						$targetY = $curRail->y + 0.0625 + max(0.0, min(1.0, 1.0 - ($nextZ - $curRail->z)));
					}
				}else{
					$aheadBlock = $this->level->getBlockAt((int) floor($candX), (int) floor($targetY), (int) floor($candZ));
					if($aheadBlock->isSolid()){
						$this->motion->x = 0.0;
						$this->motion->z = 0.0;
						break;
					}
					$nextX = $candX;
					$nextZ = $candZ;
				}
			}

			$dy = $targetY - $this->y;
			$this->motion->y = 0.0;

			$dx = $nextX - $this->x;
			$dz = $nextZ - $this->z;
			if(abs($dx) > 0.0001 || abs($dy) > 0.0001 || abs($dz) > 0.0001){
				$this->setPosition(new Vector3($nextX, $targetY, $nextZ));
				if($hSpeed > 0.01){
					$this->yaw = fmod((atan2($this->motion->z, $this->motion->x) * 180.0 / M_PI) + 360.0, 360.0);
				}
				if($rider !== null){
					$this->updateRiderPosition();
				}
				$this->updateMovement();
				$hasUpdate = true;
			}

			$dragFactor = ($rider !== null) ? 0.985 : 0.96;
			$this->motion->x *= $dragFactor;
			$this->motion->z *= $dragFactor;
			if(abs($this->motion->x) < 0.002) $this->motion->x = 0.0;
			if(abs($this->motion->z) < 0.002) $this->motion->z = 0.0;

			if($rider !== null){
				$rider->resetFallDistance();
			}
			$this->scheduleUpdate();
			return parent::onUpdate($currentTick) || $hasUpdate;
		}

		// Off-rail gravity & ground damping
		$this->motion->y -= $this->gravity;
		$this->move($this->motion->x, $this->motion->y, $this->motion->z);
		$friction = $this->onGround ? 0.5 : 0.95;
		$this->motion->x *= $friction;
		$this->motion->z *= $friction;
		$this->motion->y *= 0.96;
		if($this->getRiddenByEntity() !== null){
			$this->updateRiderPosition();
		}
		$this->updateMovement();

		return parent::onUpdate($currentTick) || abs($this->motion->x) > 0.001 || abs($this->motion->y) > 0.001 || abs($this->motion->z) > 0.001;
	}

	public function getDrops() : array{
		return [
			ItemFactory::get(Item::MINECART)
		];
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
