<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\entity;

use pocketmine\block\Block;
use pocketmine\event\entity\EntityDamageByChildEntityEvent;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\event\entity\EntityDeathEvent;
use pocketmine\event\entity\EntityEffectAddEvent;
use pocketmine\event\entity\EntityEffectRemoveEvent;
use pocketmine\entity\projectile\EnderPearl;
use pocketmine\entity\data\KnockBackData;
use pocketmine\inventory\ArmorInventory;
use pocketmine\inventory\ArmorInventoryEventProcessor;
use pocketmine\item\Armor;
use pocketmine\item\Consumable;
use pocketmine\item\Durable;
use pocketmine\item\enchantment\Enchantment;
use pocketmine\item\Item;
use pocketmine\math\Vector3;
use pocketmine\math\VoxelRayTrace;
use pocketmine\nbt\tag\ByteTag;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\FloatTag;
use pocketmine\nbt\tag\IntTag;
use pocketmine\nbt\tag\ListTag;
use pocketmine\network\mcpe\protocol\ActorEventPacket;
use pocketmine\network\mcpe\protocol\LevelSoundEventPacket;
use pocketmine\network\mcpe\protocol\MobEffectPacket;
use pocketmine\Server;
use pocketmine\Player;
use pocketmine\timings\Timings;
use pocketmine\utils\Binary;
use pocketmine\utils\Color;
use function abs;
use function array_shift;
use function atan2;
use function ceil;
use function count;
use function floor;
use function lcg_value;
use function max;
use function min;
use function mt_getrandmax;
use function mt_rand;
use function sqrt;
use function in_array;
use const M_PI;

abstract class Living extends Entity implements Damageable{

	protected $gravity = 0.08;
	protected $drag = 0.02;

	protected $attackTime = 0;

	public $deadTicks = 0;
	protected $maxDeadTicks = 25;

	protected $jumpVelocity = 0.42;

	protected $effects = [];

	protected $armorInventory;

	protected $revengeTargetId = null;
	protected $revengeTimer = 0;

	protected $lastAttackedEntityId = null;

	protected $leashed = false;
	protected $leashNbt;
	protected $leashedToEntityId = null;

	protected $moveForward = 0.0;
	protected $moveStrafing = 0.0;

    protected KnockBackData $knockBackData;

	public function getRevengeTarget() : ?Entity{
		if($this->revengeTargetId !== null){
			return $this->server->findEntity($this->revengeTargetId);
		}

		return null;
	}

	public function setRevengeTarget(?Entity $revengeTarget) : void{
		if($revengeTarget === null){
			$this->revengeTargetId = null;
		}else{
			$this->revengeTargetId = $revengeTarget->getId();
		}

		$this->revengeTimer = $this->ticksLived;
	}

	public function getLastAttackedEntity() : ?Entity{
		if($this->lastAttackedEntityId !== null){
			return $this->server->findEntity($this->lastAttackedEntityId);
		}

		return null;
	}

	public function setLastAttackedEntity(?Entity $attackedEntity) : void{
		if($attackedEntity === null){
			$this->lastAttackedEntityId = null;
		}else{
			$this->lastAttackedEntityId = $attackedEntity->getId();
		}
	}

	public function getRevengeTimer() : int{
		return $this->revengeTimer;
	}

	public function getLeashedToEntity() : ?Entity{
		if($this->leashedToEntityId !== null){
			return $this->server->findEntity($this->leashedToEntityId);
		}

		return null;
	}

	public function setLeashedToEntity(Entity $leashedToEntity, bool $send = true) : void{
		$this->leashed = true;
		$this->leashedToEntityId = $leashedToEntity->getId();

		if($send){
			$this->setGenericFlag(self::DATA_FLAG_LEASHED, true);
			$this->propertyManager->setLong(self::DATA_LEAD_HOLDER_EID, $leashedToEntity->getId());
		}
	}

	public function isLeashed() : bool{
		return $this->leashed;
	}

	abstract public function getName();

	protected function initEntity(){
		parent::initEntity();

		$this->armorInventory = new ArmorInventory($this);
		
		$this->armorInventory->setEventProcessor(new ArmorInventoryEventProcessor($this));

		$health = $this->getMaxHealth();

		if($this->namedtag->hasTag("HealF", FloatTag::class)){
			$health = $this->namedtag->getFloat("HealF");
			$this->namedtag->removeTag("HealF");
		}elseif($this->namedtag->hasTag("Health")){
			$healthTag = $this->namedtag->getTag("Health");
			$health = (float) $healthTag->getValue(); 
			if(!($healthTag instanceof FloatTag)){
				$this->namedtag->removeTag("Health");
			}
		}

		$this->setHealth($health);

		$activeEffectsTag = $this->namedtag->getListTag("ActiveEffects");
		if($activeEffectsTag !== null){
			foreach($activeEffectsTag as $e){
				$effect = Effect::getEffect($e->getByte("Id"));
				if($effect === null){
					continue;
				}

				$this->addEffect(new EffectInstance(
					$effect,
					$e->getInt("Duration"),
					Binary::unsignByte($e->getByte("Amplifier")),
					$e->getByte("ShowParticles", 1) !== 0,
					$e->getByte("Ambient", 0) !== 0
				));
			}
		}

		$this->leashed = boolval($this->namedtag->getByte("Leashed", 0));

		if($this->isLeashed() and $this->namedtag->hasTag("Leash", CompoundTag::class)){
			$this->leashNbt = $this->namedtag->getCompoundTag("Leash");
		}

		$this->setGenericFlag(self::DATA_FLAG_LEASHED, $this->leashed);

		$this->knockBackData = clone self::getDefaultKnockBackData();
	}

	protected function addAttributes() : void{
		$this->attributeMap->addAttribute(Attribute::getAttribute(Attribute::HEALTH));
		$this->attributeMap->addAttribute(Attribute::getAttribute(Attribute::FOLLOW_RANGE));
		$this->attributeMap->addAttribute(Attribute::getAttribute(Attribute::KNOCKBACK_RESISTANCE));
		$this->attributeMap->addAttribute(Attribute::getAttribute(Attribute::MOVEMENT_SPEED));
		$this->attributeMap->addAttribute(Attribute::getAttribute(Attribute::ATTACK_DAMAGE));
		$this->attributeMap->addAttribute(Attribute::getAttribute(Attribute::ABSORPTION));
	}

	public function setMovementSpeed(float $speed) : void{
		$this->attributeMap->getAttribute(Attribute::MOVEMENT_SPEED)->setValue($speed, true);
	}

	public function getMovementSpeed() : float{
		return $this->attributeMap->getAttribute(Attribute::MOVEMENT_SPEED)->getValue();
	}

	public function setAttackDamage(float $damage) : void{
		$this->attributeMap->getAttribute(Attribute::ATTACK_DAMAGE)->setValue($damage, true);
	}

	public function getAttackDamage() : float{
		return $this->attributeMap->getAttribute(Attribute::ATTACK_DAMAGE)->getValue();
	}

	public function setFollowRange(float $range) : void{
		$this->attributeMap->getAttribute(Attribute::FOLLOW_RANGE)->setValue($range, true);
	}

	public function getFollowRange() : float{
		return $this->attributeMap->getAttribute(Attribute::FOLLOW_RANGE)->getValue();
	}

	public function setHealth(float $amount){
		$wasAlive = $this->isAlive();
		parent::setHealth($amount);
		$this->attributeMap->getAttribute(Attribute::HEALTH)->setValue(ceil($this->getHealth()), true);
		if($this->isAlive() and !$wasAlive){
			$this->broadcastEntityEvent(ActorEventPacket::RESPAWN);
		}
	}

	public function getMaxHealth() : int{
		return (int) $this->attributeMap->getAttribute(Attribute::HEALTH)->getMaxValue();
	}

	public function setMaxHealth(int $amount) : void{
		$this->attributeMap->getAttribute(Attribute::HEALTH)->setMaxValue($amount)->setDefaultValue($amount);
	}

	public function getAbsorption() : float{
		return $this->attributeMap->getAttribute(Attribute::ABSORPTION)->getValue();
	}

	public function setAbsorption(float $absorption) : void{
		$this->attributeMap->getAttribute(Attribute::ABSORPTION)->setValue($absorption);
	}

	public function saveNBT(){
		parent::saveNBT();
		$this->namedtag->setFloat("Health", $this->getHealth(), true);

		if(count($this->effects) > 0){
			$effects = [];
			foreach($this->effects as $effect){
				$effects[] = new CompoundTag("", [
					new ByteTag("Id", $effect->getId()),
					new ByteTag("Amplifier", Binary::signByte($effect->getAmplifier())),
					new IntTag("Duration", $effect->getDuration()),
					new ByteTag("Ambient", $effect->isAmbient() ? 1 : 0),
					new ByteTag("ShowParticles", $effect->isVisible() ? 1 : 0)
				]);
			}

			$this->namedtag->setTag(new ListTag("ActiveEffects", $effects));
		}else{
			$this->namedtag->removeTag("ActiveEffects");
		}

		$this->namedtag->setByte("Leashed", intval($this->leashed));
		if(($leashedToEntity = $this->getLeashedToEntity())){
			$leashNbt = new CompoundTag("Leash");

			if($leashedToEntity instanceof Living){
				$leashNbt->setString("UUID", $leashedToEntity->getUniqueId()->toString());
			}elseif($leashedToEntity instanceof LeashKnot){
				$pos = $leashedToEntity->getHangingPosition();
				$leashNbt->setInt("X", $pos->x);
				$leashNbt->setInt("Y", $pos->y);
				$leashNbt->setInt("Z", $pos->z);
			}

			$this->namedtag->setTag($leashNbt);
		}
	}

	public function hasLineOfSight(Entity $entity) : bool{
		
		return true;
		
	}

	public function getEffects() : array{
		return $this->effects;
	}

	public function removeAllEffects() : void{
		foreach($this->effects as $effect){
			$this->removeEffect($effect->getId());
		}
	}

	public function removeEffect(int $effectId) : void{
		if(isset($this->effects[$effectId])){
			$effect = $this->effects[$effectId];
			$hasExpired = $effect->hasExpired();
			$ev = new EntityEffectRemoveEvent($this, $effect);
			$ev->call();
			if($ev->isCancelled()){
				if($hasExpired and !$ev->getEffect()->hasExpired()){ 
					$this->sendEffectAdd($ev->getEffect(), true);
				}
				return;
			}

			unset($this->effects[$effectId]);
			$effect->getType()->remove($this, $effect);
			$this->sendEffectRemove($effect);

			$this->recalculateEffectColor();
		}
	}

	public function getEffect(int $effectId) : ?EffectInstance{
		return $this->effects[$effectId] ?? null;
	}

	public function hasEffect(int $effectId) : bool{
		return isset($this->effects[$effectId]);
	}

	public function hasEffects() : bool{
		return !empty($this->effects);
	}

	public function addEffect(EffectInstance $effect) : bool{
		$oldEffect = null;
		$cancelled = false;

		if(isset($this->effects[$effect->getId()])){
			$oldEffect = $this->effects[$effect->getId()];
			if(
				abs($effect->getAmplifier()) < $oldEffect->getAmplifier()
				or (abs($effect->getAmplifier()) === abs($oldEffect->getAmplifier()) and $effect->getDuration() < $oldEffect->getDuration())
			){
				$cancelled = true;
			}
		}

		$ev = new EntityEffectAddEvent($this, $effect, $oldEffect);
		$ev->setCancelled($cancelled);

		$ev->call();
		if($ev->isCancelled()){
			return false;
		}

		if($oldEffect !== null){
			$oldEffect->getType()->remove($this, $oldEffect);
		}

		$effect->getType()->add($this, $effect);
		$this->sendEffectAdd($effect, $oldEffect !== null);

		$this->effects[$effect->getId()] = $effect;

		$this->recalculateEffectColor();

		return true;
	}

	protected function recalculateEffectColor() : void{
		$colors = [];
		$ambient = true;
		foreach($this->effects as $effect){
			if($effect->isVisible() and $effect->getType()->hasBubbles()){
				$level = $effect->getEffectLevel();
				$color = $effect->getColor();
				for($i = 0; $i < $level; ++$i){
					$colors[] = $color;
				}

				if(!$effect->isAmbient()){
					$ambient = false;
				}
			}
		}

		if(!empty($colors)){
			$this->propertyManager->setInt(Entity::DATA_POTION_COLOR, Color::mix(...$colors)->toARGB());
			$this->propertyManager->setByte(Entity::DATA_POTION_AMBIENT, $ambient ? 1 : 0);
		}else{
			$this->propertyManager->setInt(Entity::DATA_POTION_COLOR, 0);
			$this->propertyManager->setByte(Entity::DATA_POTION_AMBIENT, 0);
		}
	}

	public function sendPotionEffects(Player $player) : void{
		foreach($this->effects as $effect){
			$pk = new MobEffectPacket();
			$pk->entityRuntimeId = $this->id;
			$pk->effectId = $effect->getId();
			$pk->amplifier = $effect->getAmplifier();
			$pk->particles = $effect->isVisible();
			$pk->duration = $effect->getDuration();
			$pk->ambient = $effect->isAmbient();
			$pk->eventId = MobEffectPacket::EVENT_ADD;

			$player->dataPacket($pk);
		}
	}

	protected function sendEffectAdd(EffectInstance $effect, bool $replacesOldEffect) : void{

	}

	protected function sendEffectRemove(EffectInstance $effect) : void{

	}

	public function consumeObject(Consumable $consumable) : bool{
		foreach($consumable->getAdditionalEffects() as $effect){
			$this->addEffect($effect);
		}

		$consumable->onConsume($this);

		return true;
	}

	public function getJumpVelocity() : float{
		return $this->jumpVelocity + ($this->hasEffect(Effect::JUMP) ? ($this->getEffect(Effect::JUMP)->getEffectLevel() / 10) : 0);
	}

	public function jump() : void{
		if($this->onGround){
			$this->motion->y = $this->getJumpVelocity(); 
		}
	}

	public function fall(float $fallDistance) : void{
		$damage = ceil($fallDistance - 3 - ($this->hasEffect(Effect::JUMP) ? $this->getEffect(Effect::JUMP)->getEffectLevel() : 0));
		if($damage > 0){
			$ev = new EntityDamageEvent($this, EntityDamageEvent::CAUSE_FALL, $damage);
			$this->attack($ev);
		}
	}

	public function getArmorPoints() : int{
		$total = 0;
		foreach($this->armorInventory->getContents() as $item){
			$total += $item->getDefensePoints();
		}

		return $total;
	}

	public function getHighestArmorEnchantmentLevel(int $enchantmentId) : int{
		$result = 0;
		foreach($this->armorInventory->getContents() as $item){
			$result = max($result, $item->getEnchantmentLevel($enchantmentId));
		}

		return $result;
	}

	public function getArmorInventory() : ArmorInventory{
		return $this->armorInventory;
	}

	public function setOnFire(int $seconds) : void{
		parent::setOnFire($seconds - (int) min($seconds, $seconds * $this->getHighestArmorEnchantmentLevel(Enchantment::FIRE_PROTECTION) * 0.15));
	}

	public function applyDamageModifiers(EntityDamageEvent $source) : void{
		if($source->canBeReducedByArmor()){
			
			$source->setModifier(-$source->getFinalDamage() * $this->getArmorPoints() * 0.04, EntityDamageEvent::MODIFIER_ARMOR);
		}

		$cause = $source->getCause();
		if($this->hasEffect(Effect::DAMAGE_RESISTANCE) and $cause !== EntityDamageEvent::CAUSE_VOID and $cause !== EntityDamageEvent::CAUSE_SUICIDE){
			$source->setModifier(-$source->getFinalDamage() * min(1, 0.2 * $this->getEffect(Effect::DAMAGE_RESISTANCE)->getEffectLevel()), EntityDamageEvent::MODIFIER_RESISTANCE);
		}

		$totalEpf = 0;
		foreach($this->armorInventory->getContents() as $item){
			if($item instanceof Armor){
				$totalEpf += $item->getEnchantmentProtectionFactor($source);
			}
		}
		$source->setModifier(-$source->getFinalDamage() * min(ceil(min($totalEpf, 25) * (mt_rand(50, 100) / 100)), 20) * 0.04, EntityDamageEvent::MODIFIER_ARMOR_ENCHANTMENTS);

		$source->setModifier(-min($this->getAbsorption(), $source->getFinalDamage()), EntityDamageEvent::MODIFIER_ABSORPTION);
	}

	protected function applyPostDamageEffects(EntityDamageEvent $source) : void{
		$this->setAbsorption(max(0, $this->getAbsorption() + $source->getModifier(EntityDamageEvent::MODIFIER_ABSORPTION)));
		$this->damageArmor($source->getBaseDamage());

		if($source instanceof EntityDamageByEntityEvent){
			$damage = 0;
			foreach($this->armorInventory->getContents() as $k => $item){
				if($item instanceof Armor and ($thornsLevel = $item->getEnchantmentLevel(Enchantment::THORNS)) > 0){
					if(mt_rand(0, 99) < $thornsLevel * 15){
						$this->damageItem($item, 3);
						$damage += ($thornsLevel > 10 ? $thornsLevel - 10 : 1 + mt_rand(0, 3));
					}else{
						$this->damageItem($item, 1); 
					}

					$this->armorInventory->setItem($k, $item);
				}
			}

			if($damage > 0){
				$source->getDamager()->attack(new EntityDamageByEntityEvent($this, $source->getDamager(), EntityDamageEvent::CAUSE_MAGIC, $damage));
			}
		}
	}

	public function damageArmor(float $damage) : void{
		$durabilityRemoved = (int) max(floor($damage / 4), 1);

		$armor = $this->armorInventory->getContents(true);
		foreach($armor as $item){
			if($item instanceof Armor){
				$this->damageItem($item, $durabilityRemoved);
			}
		}

		$this->armorInventory->setContents($armor);
	}

	private function damageItem(Durable $item, int $durabilityRemoved) : void{
		$item->applyDamage($durabilityRemoved);
		if($item->isBroken()){
			$this->level->broadcastLevelSoundEvent($this, LevelSoundEventPacket::SOUND_BREAK);
		}
	}

	public function onAttack(EntityDamageEvent $source) : void{

	}

	public function attack(EntityDamageEvent $source){
		if($this->closed || !$this->isAlive()){
			$source->setCancelled();
			return;
		}
		if($this->noDamageTicks > 0){
			$source->setCancelled();
		}elseif($this->attackTime > 0){
			$lastCause = $this->getLastDamageCause();
			if($lastCause !== null and $lastCause->getBaseDamage() >= $source->getBaseDamage()){
				$source->setCancelled();
			}
		}

		if($this->hasEffect(Effect::FIRE_RESISTANCE) and (
				$source->getCause() === EntityDamageEvent::CAUSE_FIRE
				or $source->getCause() === EntityDamageEvent::CAUSE_FIRE_TICK
				or $source->getCause() === EntityDamageEvent::CAUSE_LAVA
			)
		){
			$source->setCancelled();
		}

		$this->applyDamageModifiers($source);

	    $needVanillaKnockBack = in_array($source->getCause(), [
	        EntityDamageEvent::CAUSE_BLOCK_EXPLOSION,
	        EntityDamageEvent::CAUSE_ENTITY_EXPLOSION
	    ]);
		if($source instanceof EntityDamageByEntityEvent and $needVanillaKnockBack){
			
			
			$base = $source->getKnockBack();
			$source->setKnockBack($base - min($base, $base * $this->getHighestArmorEnchantmentLevel(Enchantment::BLAST_PROTECTION) * 0.15));
		}

	    if(
	        $this instanceof Player &&
			$this->knockBackData->isVerticalLimitEnabled() &&
			$source instanceof EntityDamageByEntityEvent &&
			abs($source->getDamager()->getPosition()->y - $this->asLocation()->y) > $this->knockBackData->getVerticalLimit() &&
			$this->inAirTicks > 30
		){
			$this->knockBackData->setActiveVerticalLimit(true);
		}

		parent::attack($source);

		if($source->isCancelled() || $this->closed){
			return;
		}

		$this->attackTime = $this->knockBackData->isVanilla() ? $source->getAttackCooldown() : $this->knockBackData->getDelay();

		if($source instanceof EntityDamageByEntityEvent){
			$e = $source->getDamager();
			if($source instanceof EntityDamageByChildEntityEvent){
				$e = $source->getChild();
			}

			if($e instanceof EnderPearl){
			    return;
			}

			if($e !== null){
				if((
					$source->getCause() === EntityDamageEvent::CAUSE_PROJECTILE or
					$source->getCause() === EntityDamageEvent::CAUSE_ENTITY_ATTACK
				) and $e->isOnFire()){
					$this->setOnFire(2 * $this->level->getDifficulty());
				}

				if($source instanceof EntityDamageByChildEntityEvent){
					$childMotion = $e->getMotion();
					$deltaX = $childMotion->x;
					$deltaZ = $childMotion->z;
					if(($deltaX * $deltaX + $deltaZ * $deltaZ) <= 0.0001){
						$deltaX = $this->x - $e->x;
						$deltaZ = $this->z - $e->z;
					}
				}else{
					$deltaX = $this->x - $e->x;
					$deltaZ = $this->z - $e->z;
				}
				if(!$this->closed){
					$this->knockBack($e, $source->getBaseDamage(), $deltaX, $deltaZ, $source->getKnockBack(), $needVanillaKnockBack);
				}

				$attacker = $source->getDamager();
				if($attacker instanceof Living){
					$this->setRevengeTarget($attacker);
					$attacker->setLastAttackedEntity($this);
				}
			}
		}

		if($this->isAlive()){
			$this->applyPostDamageEffects($source);
			$this->doHitAnimation();
		}
	}

	protected function doHitAnimation() : void{
		$this->broadcastEntityEvent(ActorEventPacket::HURT_ANIMATION);
	}

	public function knockBack(Entity $attacker, float $damage, float $x, float $z, float $base = 0.4, bool $needVanilla = false) : void{
		$f = sqrt($x * $x + $z * $z);
		if($f <= 0){
			return;
		}

		$resistance = $this->attributeMap->getAttribute(Attribute::KNOCKBACK_RESISTANCE)->getValue();
		if($resistance > 0 && (mt_rand() / mt_getrandmax()) <= $resistance){
			return;
		}

		$f = 1 / $f;

		$motionX = $this->motion->x / 2;
		$motionY = $this->motion->y / 2;
		$motionZ = $this->motion->z / 2;

		$isVanilla = $needVanilla ? $needVanilla : $this->knockBackData->isVanilla();

		$kbX = $isVanilla ? ($base > 0 ? $base : 0.40) : $this->knockBackData->getX();
		$kbY = $isVanilla ? 0.40 : $this->knockBackData->getY();

		$motionX += $x * $f * $kbX;
		$motionY += $kbY;
		$motionZ += $z * $f * $kbX;

		if($motionY > $kbY){
			$motionY = $kbY;
		}

		if($this->knockBackData->isVerticalLimitEnabled() && $this->knockBackData->isActiveVerticalLimit()){
			$this->knockBackData->setActiveVerticalLimit(false);
			$motionY *= $this->knockBackData->getVericalLimitMultiplier();
		}

		$horizontalSpeed = sqrt($motionX * $motionX + $motionZ * $motionZ);
		$maxHorizontalSpeed = max(0.45, $kbX);
		if($horizontalSpeed > $maxHorizontalSpeed){
			$scale = $maxHorizontalSpeed / $horizontalSpeed;
			$motionX *= $scale;
			$motionZ *= $scale;
		}

		if(\pocketmine\network\NetworkDebugger::isEnabled()){
			// Projectiles and other non-living attackers do not implement getName().
			$attackerName = $attacker instanceof Living ? $attacker->getName() : basename(str_replace("\\", "/", get_class($attacker)));
			\pocketmine\network\NetworkDebugger::log("GAMEPLAY-KB", sprintf(
				"attacker=%s victim=%s@%s motion=(%.4f, %.4f, %.4f) horiz=%.4f kbX=%.3f kbY=%.3f vanilla=%s",
				$attackerName,
				$this->getName(),
				$this instanceof Player ? (string) $this->getProtocol() : "entity",
				$motionX,
				$motionY,
				$motionZ,
				$horizontalSpeed,
				$kbX,
				$kbY,
				$isVanilla ? "true" : "false"
			));
		}

		$this->setMotion(new Vector3($motionX, $motionY, $motionZ));
	}

	public function kill(){
		parent::kill();
		$this->onDeath();
		$this->startDeathAnimation();
	}

	protected function onDeath() : void{
		$ev = new EntityDeathEvent($this, $this->getDrops());
		$ev->call();
		$level = $this->level;
		if($level === null || $level->isClosed()){
			return;
		}
		foreach($ev->getDrops() as $item){
			$level->dropItem($this, $item);
		}

		$level->dropExperience($this, $this->getXpDropAmount());
	}

	protected function onDeathUpdate(int $tickDiff) : bool{
		if($this->deadTicks < $this->maxDeadTicks){
			$this->deadTicks += $tickDiff;
			if($this->deadTicks >= $this->maxDeadTicks){
				$this->endDeathAnimation();
			}
		}

		return $this->deadTicks >= $this->maxDeadTicks;
	}

	protected function startDeathAnimation() : void{
		$this->broadcastEntityEvent(ActorEventPacket::DEATH_ANIMATION);
	}

	protected function endDeathAnimation() : void{
		$this->despawnFromAll();
	}

	public function onUpdate(int $currentTick){
		if($this->closed) return false;

		$this->updateLeashedState();

		return parent::onUpdate($currentTick);
	}

	public function entityBaseTick(int $tickDiff = 1) : bool{
		Timings::$timerLivingEntityBaseTick->startTiming();

		if($revengeTarget = $this->getRevengeTarget()){
			if(!$revengeTarget->isAlive() or ($this->ticksLived - $this->revengeTimer) > 100){
				$this->setRevengeTarget(null);
			}
		}

		$hasUpdate = parent::entityBaseTick($tickDiff);

		if($this->isAlive()){
			if($this->doEffectsTick($tickDiff)){
				$hasUpdate = true;
			}

			if($this->isInsideOfSolid()){
				$hasUpdate = true;
				$ev = new EntityDamageEvent($this, EntityDamageEvent::CAUSE_SUFFOCATION, 1);
				$this->attack($ev);
			}

			if($this->doAirSupplyTick($tickDiff)){
				$hasUpdate = true;
			}
		}

		if($this->attackTime > 0){
			$this->attackTime -= $tickDiff;
		}

		Timings::$timerLivingEntityBaseTick->stopTiming();

		return $hasUpdate;
	}

	protected function doEffectsTick(int $tickDiff = 1) : bool{
		foreach($this->effects as $instance){
			$type = $instance->getType();
			if($type->canTick($instance)){
				$type->applyEffect($this, $instance);
			}
			$instance->decreaseDuration($tickDiff);
			if($instance->hasExpired()){
				$this->removeEffect($instance->getId());
			}
		}

		return !empty($this->effects);
	}

	protected function doAirSupplyTick(int $tickDiff) : bool{
		$ticks = $this->getAirSupplyTicks();
		$oldTicks = $ticks;
		if(!$this->canBreathe()){
			$this->setBreathing(false);

			if(($respirationLevel = $this->armorInventory->getHelmet()->getEnchantmentLevel(Enchantment::RESPIRATION)) <= 0 or
				lcg_value() <= (1 / ($respirationLevel + 1))
			){
				$ticks -= $tickDiff;
				if($ticks <= -20){
					$ticks = 0;
					$this->onAirExpired();
				}
			}
		}elseif(!$this->isBreathing()){
			if($ticks < ($max = $this->getMaxAirSupplyTicks())){
				$ticks += $tickDiff * 5;
			}
			if($ticks >= $max){
				$ticks = $max;
				$this->setBreathing(true);
			}
		}

		if($ticks !== $oldTicks){
			$this->setAirSupplyTicks($ticks);
		}

		return $ticks !== $oldTicks;
	}

	public function canBreathe() : bool{
		return $this->hasEffect(Effect::WATER_BREATHING) or $this->hasEffect(Effect::CONDUIT_POWER) or !$this->isUnderwater();
	}

	public function isBreathing() : bool{
		return $this->getGenericFlag(self::DATA_FLAG_BREATHING);
	}

	public function setBreathing(bool $value = true) : void{
		$this->setGenericFlag(self::DATA_FLAG_BREATHING, $value);
	}

	public function getAirSupplyTicks() : int{
		return $this->propertyManager->getShort(self::DATA_AIR);
	}

	public function setAirSupplyTicks(int $ticks) : void{
		$this->propertyManager->setShort(self::DATA_AIR, $ticks);
	}

	public function getMaxAirSupplyTicks() : int{
		return $this->propertyManager->getShort(self::DATA_MAX_AIR);
	}

	public function setMaxAirSupplyTicks(int $ticks) : void{
		$this->propertyManager->setShort(self::DATA_MAX_AIR, $ticks);
	}

	public function onAirExpired() : void{
		$ev = new EntityDamageEvent($this, EntityDamageEvent::CAUSE_DROWNING, 2);
		$this->attack($ev);
	}

	public function getDrops(){
		return [];
	}

	public function getXpDropAmount() : int{
		return 0;
	}

	public function getLineOfSight(int $maxDistance, int $maxLength = 0, array $transparent = []) : array{
		if($maxDistance > 120){
			$maxDistance = 120;
		}

		if(count($transparent) === 0){
			$transparent = null;
		}

		$blocks = [];
		$nextIndex = 0;

		foreach(VoxelRayTrace::inDirection($this->add(0, $this->eyeHeight, 0), $this->getDirectionVector(), $maxDistance) as $vector3){
			$block = $this->level->getBlockAt($vector3->x, $vector3->y, $vector3->z);
			$blocks[$nextIndex++] = $block;

			if($maxLength !== 0 and count($blocks) > $maxLength){
				array_shift($blocks);
				--$nextIndex;
			}

			$id = $block->getId();

			if($transparent === null){
				if($id !== 0){
					break;
				}
			}else{
				if(!isset($transparent[$id])){
					break;
				}
			}
		}

		return $blocks;
	}

	public function getTargetBlock(int $maxDistance, array $transparent = []) : ?Block{
		$line = $this->getLineOfSight($maxDistance, 1, $transparent);
		if(!empty($line)){
			return array_shift($line);
		}

		return null;
	}

	public function lookAt(Vector3 $target) : void{
		$horizontal = sqrt(($target->x - $this->x) ** 2 + ($target->z - $this->z) ** 2);
		$vertical = $target->y - $this->y;
		$this->pitch = -atan2($vertical, $horizontal) / M_PI * 180; 

		$xDist = $target->x - $this->x;
		$zDist = $target->z - $this->z;
		$this->yaw = atan2($zDist, $xDist) / M_PI * 180 - 90;
		if($this->yaw < 0){
			$this->yaw += 360.0;
		}
	}

	protected function sendSpawnPacket(Player $player){
		parent::sendSpawnPacket($player);

		$this->armorInventory->sendContents($player);
	}

	public function close(){
		if(!$this->closed){
			if($this->armorInventory !== null){
				$this->armorInventory->removeAllViewers(true);
				$this->armorInventory = null;
			}
			parent::close();
		}
	}

	public function allowLeashing() : bool{
		return false;
	}

	public function clearLeashed(bool $send, bool $dropLead) : void{
		if($this->isLeashed()){
			$this->leashed = false;
			$this->leashedToEntityId = null;

			if($dropLead){
				$this->level->dropItem($this, Item::get(Item::LEAD));
			}

			if($send){
				$this->setGenericFlag(self::DATA_FLAG_LEASHED, false);
				$this->propertyManager->setLong(self::DATA_LEAD_HOLDER_EID, -1);

				$this->broadcastEntityEvent(ActorEventPacket::REMOVE_LEASH);
			}
		}
	}

	public function recreateLeash() : void{
		if($this->isLeashed() and $this->leashNbt !== null){
			if($this->leashNbt->hasTag("UUID", StringTag::class)){
				$uuid = UUID::fromString($this->leashNbt->getString("UUID"));

				foreach($this->level->getCollidingEntities($this->getBoundingBox()->expandedCopy(10, 10, 10)) as $entity){
					if($entity instanceof Living){
						if($entity->getUniqueId()->equals($uuid)){
							$this->setLeashedToEntity($entity);
							break;
						}
					}
				}
			}elseif($this->leashNbt->hasTag("X", IntTag::class) and $this->leashNbt->hasTag("Y", IntTag::class) and $this->leashNbt->hasTag("Z", IntTag::class)){
				$pos = new Vector3($this->leashNbt->getInt("X"), $this->leashNbt->getInt("Y"), $this->leashNbt->getInt("Z"));
				$knot = LeashKnot::getKnotFromPosition($this->level, $pos);

				if($knot === null){
					$knot = new LeashKnot($this->level, Entity::createBaseNBT($pos));
					$knot->spawnToAll();
				}

				$this->setLeashedToEntity($knot);
			}else{
				$this->clearLeashed(false, true);
			}
		}

		$this->leashNbt = null;
	}

	public function updateLeashedState() : void{
		if($this->leashNbt !== null){
			$this->recreateLeash();
		}

		if($this->isLeashed()){
			if(!$this->isAlive()){
				$this->clearLeashed(true, true);
			}

			$leashedToEntity = $this->getLeashedToEntity();
			if($leashedToEntity === null){
				$this->clearLeashed(true, true);
			}
		}
	}

	public function onFirstInteract(Player $player, Item $item, Vector3 $clickPos) : bool{
		if($this->isLeashed() and $this->getLeashedToEntity() === $player){
			$this->clearLeashed(true, !$player->isCreative());
			return true;
		}else{
			if($item->getId() === Item::LEAD and $this->allowLeashing()){
				$this->setLeashedToEntity($player);
				$item->pop();
				return true;
			}
		}
		return $this->onInteract($player, $item, $clickPos) ?: parent::onFirstInteract($player, $item, $clickPos);
	}

	public function onInteract(Player $player, Item $item, Vector3 $clickPos) : bool{
		return false;
	}

	public function canSpawnHere() : bool{
		return true;
	}

	public function getMaxSpawnedInChunk() : int{
		return 4;
	}

	public function getMoveForward() : float{
		return $this->moveForward;
	}

	public function setMoveForward(float $moveForward) : void{
		$this->moveForward = $moveForward;
	}

	public function getMoveStrafing() : float{
		return $this->moveStrafing;
	}

	public function setMoveStrafing(float $moveStrafing) : void{
		$this->moveStrafing = $moveStrafing;
	}

	public function getKnockBackData() : KnockBackData{
		return $this->knockBackData;
	}

	public function setKnockBackData(KnockBackData $knockBackData) : void{
		$this->knockBackData = $knockBackData;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
