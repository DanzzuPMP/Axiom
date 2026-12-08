<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\block;

use pocketmine\block\utils\ColorBlockMetaHelper;
use pocketmine\item\Item;
use pocketmine\item\ItemFactory;
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\protocol\ProtocolInfo;
use pocketmine\Player;
use pocketmine\tile\Container;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\tile\ShulkerBox as TileShulkerBox;
use pocketmine\tile\Tile;

class ShulkerBox extends Transparent{
    protected $id = self::SHULKER_BOX;

    public function __construct(int $meta = 0){
        $this->meta = $meta;
    }

    public function getBlastResistance() : float{
        return 30;
    }

    public function getHardness() : float{
        return 2;
    }

    public function getToolType() : int{
        return BlockToolType::TYPE_PICKAXE;
    }

    public function getName() : string{
        return ColorBlockMetaHelper::getColorFromMeta($this->meta) . " Shulker Box";
    }

    public function place(Item $item, Block $blockReplace, Block $blockClicked, int $face, Vector3 $clickVector, Player $player = null) : bool{
        $this->getLevelNonNull()->setBlock($this, $this, true, true);
        $nbt = TileShulkerBox::createNBT($this, $face, $item, $player);
        $items = $item->getNamedTag()->getTag(Container::TAG_ITEMS);
        if ($items != null) {
            $nbt->setTag($items);
        }
        Tile::createTile(TileShulkerBox::SHULKER_BOX, $this->getLevelNonNull(), $nbt);
        return true;
    }

    public function onBreak(Item $item, Player $player = null) : bool{
        $t = $this->level->getTile($this);
        if($t instanceof TileShulkerBox && $t->getInventory() !== null){
            $t->getInventory()->removeAllViewers(true);
            $t->getInventory()->clearAll(false);
        }

        return parent::onBreak($item, $player);
    }

    public function onActivate(Item $item, Player $player = null) : bool{
        if($player instanceof Player){
            $t = $this->getLevelNonNull()->getTile($this);
            $shulker = null;
            if($t instanceof TileShulkerBox){
                $shulker = $t;
            }else{
                $shulker = Tile::createTile(TileShulkerBox::SHULKER_BOX, $this->getLevelNonNull(), TileShulkerBox::createNBT($this));
                if(!($shulker instanceof TileShulkerBox)){
                    return true;
                }
            }
            if(
                !$this->getSide(Vector3::SIDE_UP)->isTransparent() or
                !$shulker->canOpenWith($item->getCustomName())
            ){
                return true;
            }
            $player->addWindow($shulker->getInventory());
        }
        return true;
    }

    public function getDropsForCompatibleTool(Item $item) : array{
        $item = ItemFactory::get($this->id, $this->meta);

        $t = $this->level->getTile($this);
        if($t instanceof TileShulkerBox){
    	    $blockData = new CompoundTag();
			$t->writeBlockData($blockData);
			$item->setNamedTag($blockData);

			if($t->hasName()){
			    $item->setCustomName($t->getName());
			}
        }

        return [$item];
    }

    public function getBlockProtocol(int $protocol) : ?Block{
        if($protocol < ProtocolInfo::PROTOCOL_100){
            return new Chest();
        }

        return parent::getBlockProtocol($protocol);
    }
}

/* Based on PocketMine-MP (LGPL-3.0) */
