<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\entity\passive;

use pocketmine\entity\Attribute;
use pocketmine\entity\behavior\FloatBehavior;
use pocketmine\entity\behavior\FollowParentBehavior;
use pocketmine\entity\behavior\LookAtPlayerBehavior;
use pocketmine\entity\behavior\MateBehavior;
use pocketmine\entity\behavior\MountPathingBehavior;
use pocketmine\entity\behavior\PanicBehavior;
use pocketmine\entity\behavior\RandomLookAroundBehavior;
use pocketmine\entity\behavior\RandomStrollBehavior;
use pocketmine\entity\behavior\TemptBehavior;
use pocketmine\inventory\HorseInventory;
use pocketmine\inventory\InventoryHolder;
use pocketmine\item\Item;
use pocketmine\item\ItemFactory;
use pocketmine\item\Saddle;
use pocketmine\math\Vector3;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\FloatTag;
use pocketmine\nbt\tag\IntTag;
use pocketmine\network\mcpe\protocol\LevelSoundEventPacket;
use pocketmine\network\mcpe\protocol\types\WindowTypes;
use pocketmine\Player;
use function mt_rand;

class Horse extends AbstractHorse implements InventoryHolder{

	public const NETWORK_ID = self::HORSE;

	public const HORSE_VARIANT_WHITE = 0;
	public const HORSE_VARIANT_CREAMY = 1;
	public const HORSE_VARIANT_CHESTNUT = 2;
	public const HORSE_VARIANT_BROWN = 3;
	public const HORSE_VARIANT_BLACK = 4;
	public const HORSE_VARIANT_GRAY = 5;
	public const HORSE_VARIANT_DARK_BROWN = 6;

	public const HORSE_MARK_VARIANT_NONE = 0;
	public const HORSE_MARK_VARIANT_WHITE = 1;
	public const HORSE_MARK_VARIANT_WHITE_FIELD = 2;
	public const HORSE_MARK_VARIANT_WHITE_DOTS = 3;
	public const HORSE_MARK_VARIANT_BLACK_DOTS = 4;

	public $width = 1.4;
	public $height = 1.6;

	protected $inventory;

	public function getName() : string{
		return "Horse";
	}

	public function getInventory() : HorseInventory{
		return $this->inventory;
	}

	protected function addBehaviors() : void{
		$this->behaviorPool->setBehavior(0, new MountPathingBehavior($this));
		$this->behaviorPool->setBehavior(1, new FloatBehavior($this));
		$this->behaviorPool->setBehavior(2, new PanicBehavior($this, 1.25));
		$this->behaviorPool->setBehavior(3, new MateBehavior($this, 1.0));
		$this->behaviorPool->setBehavior(4, new TemptBehavior($this, [Item::WHEAT, Item::APPLE, Item::WHEAT_BLOCK, Item::GOLDEN_APPLE, Item::ENCHANTED_GOLDEN_APPLE, Item::GOLDEN_CARROT, Item::SUGAR], 1.2));
		$this->behaviorPool->setBehavior(5, new FollowParentBehavior($this, 1.1));
		$this->behaviorPool->setBehavior(6, new RandomStrollBehavior($this, 1.0));
		$this->behaviorPool->setBehavior(7, new LookAtPlayerBehavior($this, 6.0));
		$this->behaviorPool->setBehavior(8, new RandomLookAroundBehavior($this));
	}

	protected function initEntity() : void{
		parent::initEntity();

		$maxHp = $this->namedtag->hasTag("MaxHealth") ? max(15, (int) $this->namedtag->getShort("MaxHealth", 20)) : $this->getModifiedMaxHealth();
		$speed = $this->namedtag->hasTag("HorseMovementSpeed", FloatTag::class) ? $this->namedtag->getFloat("HorseMovementSpeed") : $this->getModifiedMovementSpeed();
		$jump = $this->namedtag->hasTag("HorseJumpStrength", FloatTag::class) ? $this->namedtag->getFloat("HorseJumpStrength") : $this->getModifiedJumpStrength();

		$this->setMaxHealth($maxHp);
		if(!$this->namedtag->hasTag("Health")){
			$this->setHealth($maxHp);
		}
		$this->setMovementSpeed($speed);
		$this->setJumpStrength($jump);
		$this->setFollowRange(35);

		if($this->namedtag->hasTag("Variant", IntTag::class) and $this->namedtag->hasTag("MarkVariant", IntTag::class)){
			$this->setVariant($this->namedtag->getInt("Variant"));
			$this->setMarkVariant($this->namedtag->getInt("MarkVariant"));
		}else{
			$this->setVariant(mt_rand(0, 6));
			$this->setMarkVariant(mt_rand(0, 4));
		}

		$this->inventory = new HorseInventory($this);

		if($this->namedtag->hasTag("ArmorItem", CompoundTag::class)){
			$this->inventory->setArmor(Item::nbtDeserialize($this->namedtag->getCompoundTag("ArmorItem")));
		}

		if($this->namedtag->hasTag("SaddleItem", CompoundTag::class)){
			$this->inventory->setSaddle(Item::nbtDeserialize($this->namedtag->getCompoundTag("SaddleItem")));
		}
		if($this->isSaddled() && $this->inventory->getSaddle()->isNull()){
			$this->inventory->setSaddle(ItemFactory::get(Item::SADDLE));
		}
	}

	public function addAttributes() : void{
		parent::addAttributes();

		$this->attributeMap->addAttribute(Attribute::getAttribute(Attribute::HORSE_JUMP_STRENGTH));
	}

	public function getRiderSeatPosition(int $seatNumber = 0) : Vector3{
		return new Vector3(0, 1.1, -0.2);
	}

	public function setSaddled(bool $value = true) : void{
		parent::setSaddled($value);

		$this->setGenericFlag(self::DATA_FLAG_CAN_POWER_JUMP, $value);
		if(!empty($this->hasSpawned)){
			$this->sendData($this->getViewers());
		}
	}

	public function onInteract(Player $player, Item $item, Vector3 $clickPos) : bool{
		if($player->isSneaking()){
			if($this->isTamed()){
				$player->setCurrentWindowType(WindowTypes::HORSE);
				$player->addWindow($this->inventory);
			}elseif(!$this->isBaby()){
				$this->rearUp();
			}
			return true;
		}
		if($this->tryFeedFood($player, $item)){
			return true;
		}
		if(!$this->isBaby() && $this->isTamed()){
			if(($item instanceof Saddle || $item->getId() === Item::SADDLE) && !$this->isSaddled()){
				$this->inventory->setSaddle(ItemFactory::get(Item::SADDLE));
				$this->setSaddled(true);
				if(!$player->isCreative()){
					$item->pop();
				}
				$this->level->broadcastLevelSoundEvent($this, LevelSoundEventPacket::SOUND_SADDLE);
				return true;
			}
			$id = $item->getId();
			if($id >= Item::HORSE_ARMOR_LEATHER && $id <= Item::HORSE_ARMOR_DIAMOND && $this->inventory->getArmor()->isNull()){
				$equipped = clone $item;
				$equipped->setCount(1);
				$this->inventory->setArmor($equipped);
				if(!$player->isCreative()){
					$item->pop();
				}
				$this->level->broadcastLevelSoundEvent($this, LevelSoundEventPacket::SOUND_ARMOR);
				return true;
			}
		}
		return parent::onInteract($player, $item, $clickPos);
	}

	public function sendSpawnPacket(Player $player) : void{
		parent::sendSpawnPacket($player);

		$this->inventory->sendArmor($player);
	}

	public function doHitAnimation() : void{
		parent::doHitAnimation();

		foreach($this->getViewers() as $player){ 
			$this->inventory->sendArmor($player);
		}
	}

	public function onDeath() : void{
		parent::onDeath();

		if($this->level !== null && !$this->level->isClosed() && $this->inventory !== null){
			$this->inventory->dropContents($this->level, $this);
		}
	}

	public function saveNBT() : void{
		parent::saveNBT();

		if($this->inventory !== null){
			$this->namedtag->setTag($this->inventory->getSaddle()->nbtSerialize(-1, "SaddleItem"));
			$this->namedtag->setTag($this->inventory->getArmor()->nbtSerialize(-1, "ArmorItem"));
		}
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
