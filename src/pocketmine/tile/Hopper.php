<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\tile;

use pocketmine\inventory\ShulkerBoxInventory;
use pocketmine\inventory\HopperInventory;
use pocketmine\inventory\FurnaceInventory;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\item\Item;
use pocketmine\entity\object\ItemEntity as DroppedItem;
use pocketmine\inventory\InventoryHolder;
use pocketmine\tile\Furnace;
use pocketmine\math\Vector3;
use pocketmine\math\AxisAlignedBB;

class Hopper extends Spawnable implements InventoryHolder, Container, Nameable{

    use ContainerTrait;
    use NameableTrait;

    private const TAG_TRANSFER_COOLDOWN = "TransferCooldown";

    private $inventory;

    private $transferCooldown = 0;

    public function readSaveData(CompoundTag $nbt) : void{
        $this->inventory = new HopperInventory($this);

        $this->loadItems($nbt);
        $this->loadName($nbt);

        $this->transferCooldown = $nbt->getInt(self::TAG_TRANSFER_COOLDOWN, 0);

        $this->scheduleUpdate();
    }

    protected function writeSaveData(CompoundTag $nbt) : void{
        $this->saveItems($nbt);
        $this->saveName($nbt);

        $nbt->setInt(self::TAG_TRANSFER_COOLDOWN, $this->transferCooldown);
    }

    public function close() : void{
        if(!$this->closed){
            $this->inventory->removeAllViewers(true);
            $this->inventory = null;

            parent::close();
        }
    }

    public function getDefaultName() : string{
        return "Hopper";
    }

    public function getInventory(){
        return $this->inventory;
    }

    public function getRealInventory(){
        return $this->inventory;
    }

	/**
	 * Resolves server-configured cooldown (default 8 ticks) for balanced hopper item transfer.
	 */
    public function resetCooldownTicks(){
        $this->transferCooldown = $this->getLevel()->getServer()->hopperTransferTicks ?? 8;
    }

    public function onUpdate(): bool{
        
        
		$pickupCollisionBox = new AxisAlignedBB(
		    $this->getBlock()->getX(),
		    $this->getBlock()->getY() + 1,
		    $this->getBlock()->getZ(),
		    $this->getBlock()->getX() + 1,
		    $this->getBlock()->getY() + 1.75,
		    $this->getBlock()->getZ() + 1
		);
		foreach($this->getBlock()->getLevel()->getNearbyEntities($pickupCollisionBox) as $entity){
			if($entity->isClosed() || $entity->isFlaggedForDespawn() || !$entity instanceof DroppedItem){
				continue;
			}
			
			
			
			
			$item = $entity->getItem();
			if(!$this->inventory->canAddItem($item)){
				continue;
			}

			$this->inventory->addItem($item);
			$entity->flagForDespawn();
        }

        if($this->transferCooldown > 0){ 
            $this->transferCooldown--;
            return true;
        }

        // Pause hopper transfers when powered by an adjacent active redstone source
        $level = $this->getLevel();
        $block = $this->getBlock();
        for($side = 0; $side <= 5; ++$side){
            $adj = $block->getSide($side);
            if($adj instanceof \pocketmine\block\RedstoneSource && $adj->isActivated($block)){
                return true;
            }
        }

        $source = $level->getTile($block->getSide(Vector3::SIDE_UP));
        if($source instanceof ShulkerBox){
            return true;
        }

        if($source instanceof Tile and $source instanceof InventoryHolder and !($source instanceof Furnace)){
            $inventory = $source->getInventory();
            $firstSlot = $inventory->firstOccupied();
            if($firstSlot >= 0){
                $item = clone $inventory->getItem($firstSlot);
                $item->setCount(1);
                if(!$item->isNull() && $this->inventory->canAddItem($item)){
                    $this->inventory->addItem($item);
                    $inventory->removeItem($item);
                    $this->resetCooldownTicks();
                    if($source instanceof Hopper){
                        $source->resetCooldownTicks();
                    }
                }
            }
        }

        $facing = $block->getDamage();
        $belowHopper = ($facing === Vector3::SIDE_DOWN && $level->getTile($block->getSide(Vector3::SIDE_DOWN)) instanceof Hopper);
        if(!$belowHopper){
            $target = $level->getTile($block->getSide($facing));
            if($target instanceof Tile and $target instanceof InventoryHolder){
                $inv = $target->getInventory();
                foreach($this->inventory->getContents() as $item){
                    if($item->getId() === Item::AIR or $item->getCount() < 1){
                        continue;
                    }

                    $targetItem = clone $item;
                    $targetItem->setCount(1);

                    if(!(($targetItem->getId() === Item::SHULKER_BOX or $targetItem->getId() === Item::UNDYED_SHULKER_BOX) && $inv instanceof ShulkerBoxInventory)){
                        if($inv instanceof FurnaceInventory){
                            $smelting = $inv->getSmelting();
                            if(!$smelting->isNull()){
                                if(!$smelting->equals($targetItem, true, false) or $smelting->getCount() >= $smelting->getMaxStackSize()){
                                    break;
                                }
                            }
                        }
                        if($inv->canAddItem($targetItem)){
                            $this->inventory->removeItem($targetItem);
                            $inv->addItem($targetItem);
                            $this->resetCooldownTicks();
                            if($target instanceof Hopper){
                                $target->resetCooldownTicks();
                            }
                            break;
                        }
                    }

                }
            }
        }

        return true;
    }
}

/* Based on PocketMine-MP (LGPL-3.0) */
