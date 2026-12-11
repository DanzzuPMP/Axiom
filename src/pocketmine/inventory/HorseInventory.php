<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\inventory;

use pocketmine\entity\EntityIds;
use pocketmine\entity\passive\Horse;
use pocketmine\item\Item;
use pocketmine\item\ItemFactory;
use pocketmine\nbt\NetworkLittleEndianNBTStream;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\IntTag;
use pocketmine\nbt\tag\ListTag;
use pocketmine\nbt\tag\ShortTag;
use pocketmine\nbt\tag\StringTag;
use pocketmine\network\mcpe\protocol\ContainerClosePacket;
use pocketmine\network\mcpe\protocol\ContainerOpenPacket;
use pocketmine\network\mcpe\protocol\LevelSoundEventPacket;
use pocketmine\network\mcpe\protocol\MobArmorEquipmentPacket;
use pocketmine\network\mcpe\protocol\ProtocolInfo;
use pocketmine\network\mcpe\protocol\types\WindowTypes;
use pocketmine\network\mcpe\protocol\UpdateEquipPacket;
use pocketmine\Player;

class HorseInventory extends AbstractHorseInventory{
	protected $holder;

	public function getName() : string{
		return "Horse";
	}

	public function getDefaultSize() : int{
		return 2;
	}

	public function getArmor() : Item{
		return $this->getItem(1);
	}

	public function setArmor(Item $armor) : void{
		$this->setItem(1, $armor);

		foreach($this->viewers as $player){
			$this->sendArmor($player);
		}
	}

	public function getNetworkType() : int{
		return WindowTypes::HORSE;
	}

	public function onSlotChange(int $index, Item $before, bool $send) : void{
		parent::onSlotChange($index, $before, $send);

		if($index === 0){
			$nowSaddled = !$this->getSaddle()->isNull();
			$this->holder->setSaddled($nowSaddled);
			if($before->isNull() && $nowSaddled){
				$this->holder->level->broadcastLevelSoundEvent($this->holder, LevelSoundEventPacket::SOUND_SADDLE, -1, EntityIds::HORSE);
			}
		}elseif($index === 1){
			$sent = [];
			foreach($this->holder->getViewers() as $player){
				$sent[$player->getId()] = true;
				$this->sendArmor($player);
			}
			foreach($this->viewers as $player){
				if(!isset($sent[$player->getId()])){
					$this->sendArmor($player);
				}
			}

			$this->holder->level->broadcastLevelSoundEvent($this->holder, LevelSoundEventPacket::SOUND_ARMOR, -1, EntityIds::HORSE);
		}
	}

	public function getHolder(){
		return $this->holder;
	}

	public function sendArmor(Player $player) : void{
		$air = ItemFactory::get(Item::AIR);

		$pk = new MobArmorEquipmentPacket();
		$pk->entityRuntimeId = $this->getHolder()->getId();
		$pk->head = $air;
		$pk->chest = $this->getItem(1);
		$pk->legs = $air;
		$pk->feet = $air;
		$pk->body = $this->getItem(1);

		$player->sendDataPacket($pk);
	}

	public function onOpen(Player $who) : void{
		parent::onOpen($who);

		$openPk = new ContainerOpenPacket();
		$openPk->windowId = $who->getWindowId($this);
		$openPk->type = $this->getNetworkType();
		$openPk->slots = $this->getDefaultSize();
		if(!$who->isJavaClient() && $who->getProtocol() < ProtocolInfo::PROTOCOL_90){
			$openPk->x = $this->holder->getId();
			$openPk->y = 0;
			$openPk->z = 0;
		}else{
			$openPk->x = $this->holder->getFloorX();
			$openPk->y = $this->holder->getFloorY();
			$openPk->z = $this->holder->getFloorZ();
		}
		$openPk->entityUniqueId = $this->holder->getId();
		$who->dataPacket($openPk);

		if($who->getProtocol() >= ProtocolInfo::PROTOCOL_90 && !$who->isJavaClient()){
			$pk = new UpdateEquipPacket();
			$pk->entityUniqueId = $this->holder->getId();
			$pk->windowSlotCount = 0;
			$pk->windowType = $this->getNetworkType();
			$pk->windowId = $who->getWindowId($this);
			$pk->namedtag = (new NetworkLittleEndianNBTStream())->write($this->getNamedtag($who->getProtocol()));

			$who->sendDataPacket($pk);
		}

	    $this->sendArmor($who);
		$this->sendContents($who);
	}

	public function onClose(Player $who) : void{
		$pk = new ContainerClosePacket();
		$pk->windowId = $who->getWindowId($this);
		$pk->windowType = $who->getCurrentWindowType();
		$pk->server = $who->getClosingWindowId() !== $pk->windowId;
		$who->dataPacket($pk);
		parent::onClose($who);
	}

	public function getNamedtag(int $playerProtocol) : CompoundTag{
		if($playerProtocol >= ProtocolInfo::PROTOCOL_392){
			$saddle = [
				new ListTag("acceptedItems", [
					new CompoundTag("", [
						new CompoundTag("slotItem", [
							new ShortTag("Aux", 32767),
							new StringTag("Name", "minecraft:saddle")
						])
					])
				]),
				new IntTag("slotNumber", 0)
			];
			if(!$this->getSaddle()->isNull()){
				$saddle[] = new CompoundTag("item", [
					new StringTag("Name", "minecraft:saddle"),
					new ShortTag("Aux", 32767)
				]);
			}
			$armor = [
				new ListTag("acceptedItems", [
					new CompoundTag("", [
						new CompoundTag("slotItem", [
							new ShortTag("Aux", 32767),
							new StringTag("Name", "minecraft:leather_horse_armor")
						])
					]),
					new CompoundTag("", [
						new CompoundTag("slotItem", [
							new ShortTag("Aux", 32767),
							new StringTag("Name", "minecraft:iron_horse_armor")
						])
					]),
					new CompoundTag("", [
						new CompoundTag("slotItem", [
							new ShortTag("Aux", 32767),
							new StringTag("Name", "minecraft:golden_horse_armor")
						])
					]),
					new CompoundTag("", [
						new CompoundTag("slotItem", [
							new ShortTag("Aux", 32767),
							new StringTag("Name", "minecraft:diamond_horse_armor")
						])
					])
				]),
				new IntTag("slotNumber", 1)
			];
			if(!$this->getArmor()->isNull()){
				$armor[] = new CompoundTag("item", [
					new StringTag("Name", $this->translateHorseArmorIdToStringName($this->getArmor()->getId())),
					new ShortTag("Aux", 32767)
				]);
			}
			return new CompoundTag("", [
				new ListTag("slots", [
					new CompoundTag("", $saddle),
					new CompoundTag("", $armor)
				])
			]);
	    }else{
			return new CompoundTag("", [
				new ListTag("slots", [
					new CompoundTag("", [
						new ListTag("acceptedItems", [
							new CompoundTag("", [
								(ItemFactory::get(Item::SADDLE))->nbtSerialize(-1, "slotItem")
							])
						]),
						$this->getSaddle()->nbtSerialize(-1, "item"),
						new IntTag("slotNumber", 0)
					]),
					new CompoundTag("", [
						new ListTag("acceptedItems", [
							new CompoundTag("", [
								(ItemFactory::get(Item::HORSE_ARMOR_DIAMOND))->nbtSerialize(-1, "slotItem")
							]),
							new CompoundTag("", [
								(ItemFactory::get(Item::HORSE_ARMOR_GOLD))->nbtSerialize(-1, "slotItem")
							]),
							new CompoundTag("", [
								(ItemFactory::get(Item::HORSE_ARMOR_IRON))->nbtSerialize(-1, "slotItem")
							]),
							new CompoundTag("", [
								(ItemFactory::get(Item::HORSE_ARMOR_LEATHER))->nbtSerialize(-1, "slotItem")
							])
						]),
						$this->getArmor()->nbtSerialize(-1, "item"),
						new IntTag("slotNumber", 1)
					])
				])
			]);
	    }
	}

	
	public function translateHorseArmorIdToStringName(int $armorId) : string{
		return match($armorId){
			Item::HORSE_ARMOR_DIAMOND => "minecraft:diamond_horse_armor",
			Item::HORSE_ARMOR_GOLD => "minecraft:golden_horse_armor",
			Item::HORSE_ARMOR_IRON => "minecraft:iron_horse_armor",
			Item::HORSE_ARMOR_LEATHER => "minecraft:leather_horse_armor",
			default => "minecraft:leather_horse_armor",
	    };
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
