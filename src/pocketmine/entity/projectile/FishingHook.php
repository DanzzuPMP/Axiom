<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\entity\projectile;

use pocketmine\block\Block;
use pocketmine\block\Water;
use pocketmine\entity\Entity;
use pocketmine\entity\object\ItemEntity;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\event\player\PlayerFishEvent;
use pocketmine\item\FishingRod;
use pocketmine\item\Item;
use pocketmine\item\ItemFactory;
use pocketmine\level\Level;
use pocketmine\level\particle\GenericParticle;
use pocketmine\level\particle\Particle;
use pocketmine\math\AxisAlignedBB;
use pocketmine\math\RayTraceResult;
use pocketmine\math\Vector3;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\network\mcpe\protocol\ActorEventPacket;
use pocketmine\Player;
use function cos;
use function floor;
use function mt_rand;
use function sin;
use function sqrt;

class FishingHook extends Projectile{

	public const NETWORK_ID = self::FISHING_HOOK;

	public $height = 0.15;
	public $width = 0.15;
	protected $gravity = 0.03;
	protected $drag = 0.05;

	protected $caughtEntity;
	protected $ticksCatchable = 0;
	protected $ticksCaughtDelay = 0;
	protected $ticksCatchableDelay = 0;
	protected $fishApproachAngle = 0;

	public function attack(EntityDamageEvent $source) : void{
		if($source instanceof EntityDamageByEntityEvent){
			$source->setCancelled();
		}
		parent::attack($source);
	}

	public function __construct(Level $level, CompoundTag $nbt, ?Entity $owner = null){
		parent::__construct($level, $nbt, $owner);

		if($owner instanceof Player){
			$owner->setFishingHook($this);

			$this->handleHookCasting($this->motion->x, $this->motion->y, $this->motion->z, 1.25, 1.0);
		}
	}

	public function onHitEntity(Entity $entityHit, RayTraceResult $hitResult) : bool{
		$entityHit->attack(new EntityDamageByEntityEvent($this, $entityHit, EntityDamageEvent::CAUSE_ENTITY_ATTACK, 0));

		$this->mountEntity($entityHit);

		return true;
	}

	public function canBePushed() : bool{
		return false;
	}

	public function handleHookCasting(float $x, float $y, float $z, float $f1, float $f2){
		$f = sqrt($x * $x + $y * $y + $z * $z);
		if($f <= 0.0001){
			return;
		}
		$x = $x / $f;
		$y = $y / $f;
		$z = $z / $f;
		$x = $x + $this->random->nextSignedFloat() * 0.0075 * $f2;
		$y = $y + $this->random->nextSignedFloat() * 0.0075 * $f2;
		$z = $z + $this->random->nextSignedFloat() * 0.0075 * $f2;
		$this->motion->x = $x * $f1;
		$this->motion->y = $y * $f1;
		$this->motion->z = $z * $f1;
	}

	protected function onHitBlock(Block $blockHit, RayTraceResult $hitResult) : void{
		$bAbove = $this->level->getBlockAt($blockHit->x, $blockHit->y + 1, $blockHit->z);
		if($bAbove instanceof Water || $this->level->getBlock($this) instanceof Water){
			// Never lock hook into seafloor/shore blocks while immersed in water
			$this->blockHit = null;
			$this->motion->y = max($this->motion->y, 0.08);
			return;
		}
		parent::onHitBlock($blockHit, $hitResult);
	}

	public function onUpdate(int $currentTick) : bool{
		if($this->closed) return false;

		$owner = $this->getOwningEntity();

		$d10 = 0.0;
		$blockHere = $this->level->getBlockAt((int) floor($this->x), (int) floor($this->y), (int) floor($this->z));
		if(!($blockHere instanceof Water)){
			$blockHere = $this->level->getBlockAt((int) floor($this->x), (int) floor($this->y - 0.15), (int) floor($this->z));
		}
		if($blockHere instanceof Water){
			$dmg = $blockHere->getDamage();
			$waterTop = $blockHere->y + 1.0 - ($dmg < 8 ? $dmg / 8.0 : 0.0);
			if($this->y <= $waterTop){
				$d10 = max(0.05, $this->y <= $waterTop ? (($waterTop - $this->y) / max(0.15, $this->height)) : 0.0);
				if($d10 > 1.0){
					$d10 = 1.0;
				}
			}
		}

		// Only treat the bobber as stuck in solid ground when NOT immersed in water.
		$inGround = $d10 <= 0.0 && $this->level->getBlock($this)->isSolid();

		if($inGround){
			$this->motion->x *= $this->random->nextFloat() * 0.2;
			$this->motion->y *= $this->random->nextFloat() * 0.2;
			$this->motion->z *= $this->random->nextFloat() * 0.2;
		}

		$hasUpdate = parent::onUpdate($currentTick);

		if($owner instanceof Player){
			if($owner->isClosed() or !$owner->isAlive() or !($owner->getInventory()->getItemInHand() instanceof FishingRod) or $owner->distanceSquared($this) > 1024){
				$this->flagForDespawn();
			}

			if(!$inGround){
				$hasUpdate = true;

				$f6 = 0.92;

				if($this->onGround or $this->isCollidedHorizontally){
					$f6 = 0.5;
				}

				if($this->isValid() and $d10 > 0.0){
					$l = 1;

					if($this->ticksCatchable > 0){
						--$this->ticksCatchable;

						if($this->ticksCatchable <= 0){
							$this->ticksCaughtDelay = 0;
							$this->ticksCatchableDelay = 0;
						}
					}elseif($this->ticksCatchableDelay > 0){
						$this->ticksCatchableDelay -= $l;

						if($this->ticksCatchableDelay <= 0){
							$this->broadcastEntityEvent(ActorEventPacket::FISH_HOOK_HOOK);
							$this->motion->y -= 0.25;
							$this->ticksCatchable = mt_rand(25, 50);
							$splashY = floor($this->y) + 0.95;
							for($k = 0; $k < 6; ++$k){
								$ox = ($this->random->nextSignedFloat()) * 0.25;
								$oz = ($this->random->nextSignedFloat()) * 0.25;
								$this->level->addParticle(new GenericParticle(new Vector3($this->x + $ox, $splashY, $this->z + $oz), Particle::TYPE_WATER_SPLASH));
							}
						}else{
							$this->fishApproachAngle = $this->fishApproachAngle + $this->random->nextSignedFloat() * 4.0;
							$f7 = $this->fishApproachAngle * 0.01745;
							$f10 = sin($f7);
							$f11 = cos($f7);
							$d13 = $this->x + ($f10 * $this->ticksCatchableDelay * 0.1);
							$d16 = $this->z + ($f11 * $this->ticksCatchableDelay * 0.1);
							$blockY = (int) floor($this->y);
							$block1 = $this->level->getBlockAt((int) floor($d13), $blockY, (int) floor($d16));
							if(!($block1 instanceof Water)){
								$block1 = $this->level->getBlockAt((int) floor($d13), $blockY - 1, (int) floor($d16));
							}

							if($block1 instanceof Water){
								$surfaceY = $block1->y + 0.95;
								if($this->random->nextFloat() < 0.35){
									$this->level->addParticle(new GenericParticle(new Vector3($d13, $surfaceY - 0.05, $d16), Particle::TYPE_BUBBLE));
								}

								$this->level->addParticle(new GenericParticle(new Vector3($d13, $surfaceY, $d16), Particle::TYPE_WATER_WAKE));
							}
						}
					}elseif($this->ticksCaughtDelay > 0){
						$this->ticksCaughtDelay -= $l;
						$f1 = 0.15;

						if($this->ticksCaughtDelay < 20){
							$f1 = ($f1 + (20 - $this->ticksCaughtDelay) * 0.05);
						}elseif($this->ticksCaughtDelay < 40){
							$f1 = ($f1 + (40 - $this->ticksCaughtDelay) * 0.02);
						}elseif($this->ticksCaughtDelay < 60){
							$f1 = ($f1 + (60 - $this->ticksCaughtDelay) * 0.01);
						}

						if($this->random->nextFloat() < $f1){
							$f9 = mt_rand(0, 360) * 0.01745;
							$f2 = mt_rand(20, 50);
							$d12 = $this->x + (sin($f9) * $f2 * 0.1);
							$d6 = $this->z + (cos($f9) * $f2 * 0.1);
							$blockY = (int) floor($this->y);
							$block = $this->level->getBlockAt((int) floor($d12), $blockY, (int) floor($d6));
							if(!($block instanceof Water)){
								$block = $this->level->getBlockAt((int) floor($d12), $blockY - 1, (int) floor($d6));
							}

							if($block instanceof Water){
								$this->level->addParticle(new GenericParticle(new Vector3($d12, $block->y + 0.95, $d6), Particle::TYPE_WATER_SPLASH));
							}
						}

						if($this->ticksCaughtDelay <= 0){
							$this->ticksCatchableDelay = mt_rand(20, 48);
							$this->fishApproachAngle = mt_rand(0, 360);
						}
					}else{
						$this->ticksCaughtDelay = mt_rand(60, 220);
					}

					if($this->ticksCatchable > 0){
						$this->motion->y -= ($this->random->nextFloat() * $this->random->nextFloat() * $this->random->nextFloat()) * 0.2;
					}
				}

				// FishingHook overrides tryChangeMovement() to air-no-op, so vanilla buoyancy+gravity
				// operates uniformly via $d11 = ($d10 * 2 - 1): -0.04 in air, 0.0 at surface, +0.04 submerged.
				$d11 = $d10 * 2.0 - 1.0;
				$this->motion->y += 0.04 * $d11;
				if($d10 > 0.0){
					$f6 = $f6 * 0.9;
					$this->motion->y *= 0.8;
				}

				$this->motion->x *= $f6;
				$this->motion->y *= $f6;
				$this->motion->z *= $f6;
			}
		}else{
			$this->flagForDespawn();
		}

		return $hasUpdate;
	}

	public function close() : void{
		parent::close();

		$owner = $this->getOwningEntity();
		if($owner instanceof Player){
			$owner->setFishingHook(null);
		}
		$this->dismountEntity();
	}

	public function handleHookRetraction() : void{
		$angler = $this->getOwningEntity();
		if($this->isValid() and $angler instanceof Player){
			if($this->getRidingEntity() != null){
				$ev = new PlayerFishEvent($angler, $this, PlayerFishEvent::STATE_CAUGHT_ENTITY, null, null, null);
				$ev->call();

				if(!$ev->isCancelled()){
					$d0 = $angler->x - $this->x;
					$d2 = $angler->y - $this->y;
					$d4 = $angler->z - $this->z;
					$d6 = sqrt($d0 * $d0 + $d2 * $d2 + $d4 * $d4);
					$d8 = 0.1;
					$this->getRidingEntity()->setMotion(new Vector3($d0 * $d8, $d2 * $d8 + sqrt($d6) * 0.08, $d4 * $d8));
				}
			}elseif($this->ticksCatchable > 0){
				
				$rndCatch = mt_rand(0, 100);
				if($rndCatch < 81){
				    $items = [
					    Item::RAW_FISH, Item::PUFFERFISH, Item::RAW_SALMON, Item::CLOWNFISH
				    ];
				}elseif($rndCatch < 101){
					$items = [
					    Item::CLOCK, Item::COMPASS, Item::FLINT_STEEL, Item::GLASS_BOTTLE, Item::LEATHER_BOOTS, Item::ROTTEN_FLESH, Item::STICK, Item::FISHING_ROD, Item::RABBIT_FOOT, Item::EXPERIENCE_BOTTLE, Item::DEAD_BUSH, Item::BUCKET, Item::BONE, Item::FLOWER_POT
				    ];
				}
				$randomFish = $items[mt_rand(0, count($items) - 1)];
				$result = ItemFactory::get($randomFish);

				$name = null;
				$lore = null;

				$ev = new PlayerFishEvent($angler, $this, PlayerFishEvent::STATE_CAUGHT_FISH, $result, $name, $lore, $this->random->nextBoundedInt(6) + 1);
				$ev->call();

				if(!$ev->isCancelled()){
					$result = $ev->getResult();
					$name = $ev->getName();
				        $lore = $ev->getLore();
					$nbt = Entity::createBaseNBT($this);
					$nbt->setTag($result->nbtSerialize(-1, "Item"));

					$entityitem = new ItemEntity($this->level, $nbt);
					$d0 = $angler->x - $this->x;
					$d2 = $angler->y - $this->y;
					$d4 = $angler->z - $this->z;
					$d6 = sqrt($d0 * $d0 + $d2 * $d2 + $d4 * $d4);
					$d8 = 0.1;
					$entityitem->setMotion(new Vector3($d0 * $d8, $d2 * $d8 + sqrt($d6) * 0.12 + 0.25, $d4 * $d8));
					$entityitem->spawnToAll();
					if($name !== null){
					    $entityitem->getItem()->setCustomName($name);
					}
					if($lore !== null){
					    $entityitem->getItem()->setLore([$lore]);
					}
					$this->level->dropExperience($angler, $ev->getXpDropAmount());
				}
			}

			$this->flagForDespawn();
		}
	}

	protected function tryChangeMovement() : void{
		
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
