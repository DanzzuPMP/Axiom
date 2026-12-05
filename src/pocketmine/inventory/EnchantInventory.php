<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\inventory;

use pocketmine\level\Position;
use pocketmine\network\mcpe\protocol\types\WindowTypes;
use pocketmine\item\Armor;
use pocketmine\item\enchantment\Enchantment;
use pocketmine\item\Item;
use pocketmine\item\ItemFactory;
use pocketmine\item\Tool;
use pocketmine\block\Block;
use pocketmine\Player;
use function count;
use function max;
use function mt_rand;

class EnchantInventory extends ContainerInventory{

	protected $holder;

    private $levels = null;
    private $bookshelfAmount = 0;
    private $players = [];

	public function __construct(Position $pos){
		parent::__construct($pos->asPosition());
	}

	public function getNetworkType() : int{
		return WindowTypes::ENCHANTMENT;
	}

	public function getName() : string{
		return "Enchantment Table";
	}

	public function getDefaultSize() : int{
		return 2; 
	}

	public function getHolder(){
		return $this->holder;
	}

    public function onOpen(Player $who) : void{
        parent::onOpen($who);

        if($this->levels === null){
            $this->bookshelfAmount = $this->countBookshelf();

            if($this->bookshelfAmount < 0){
                $this->bookshelfAmount = 0;
            }

            if($this->bookshelfAmount > 15){
                $this->bookshelfAmount = 15;
            }

            $base = mt_rand(1, 8) + ($this->bookshelfAmount / 2) + mt_rand(0, $this->bookshelfAmount);
            $this->levels = [
                0 => max($base / 3, 1),
                1 => (($base * 2) / 3 + 1),
                2 => max($base, $this->bookshelfAmount * 2)
            ];
        }
    }

    public function onResolve(Player $player, int $takeOffLevel) : void{
        if($player->getXpLevel() < $takeOffLevel){
            return;
        }

        $this->players[$player->getName()] = $takeOffLevel;
    }

	public function onClose(Player $who) : void{
		parent::onClose($who);

        if(isset($this->players[$who->getName()])){
            unset($this->players[$who->getName()]);
        }

        if(count($this->getViewers()) === 0){
            $this->levels = null;
            $this->bookshelfAmount = 0;
        }
	}

    public function handleChange(Player $player, Item $real, Item $item, int $slot){
        if(!isset($this->players[$player->getName()])){
            return;
        }

        $floatingContents = $player->getTransactionQueue()->getInventory()->getContents();
        if(count($floatingContents) === 2){
            $firstItem = null;
            $secondItem = null;
            foreach($floatingContents as $unknownItem){
                if(!$unknownItem instanceof Item){
                    continue;
                }
                if($firstItem === null){
                    $firstItem = $unknownItem;
                }elseif($secondItem === null){
                    $secondItem = $unknownItem;
                }
            }
            if($firstItem === null or $secondItem === null){
                return;
            }
            if($firstItem->getId() === Item::AIR or $secondItem->getId() === Item::AIR){
                return;
            }
            if($firstItem->getId() === Item::DYE and $firstItem->getDamage() === 4){ //slot 0 is lapis
                $before = $secondItem;
                $lapis = $firstItem;
            }else{
                $before = $firstItem;
                $lapis = $secondItem;
            }
            if($before instanceof Tool or $before instanceof Armor or $before->getId() === Item::BOOK){
                if($this->onEnchant($player, $before, $item, $slot)){
                    $player->subtractXp($this->players[$player->getName()]);
                    $player->getTransactionQueue()->getInventory()->clearAll();
                    $lapis->setCount($lapis->getCount() - $this->players[$player->getName()]);
                    $player->getTransactionQueue()->getInventory()->addItem($lapis);
                    if($real->getId() !== Item::AIR){
                        $player->getTransactionQueue()->getInventory()->addItem($real);
                    }
                }
            }
        }
        unset($this->players[$player->getName()]);
    }

    public function onEnchant(Player $who, Item $before, Item $after, $slot) : bool{
        $result = ($before->getId() === Item::BOOK) ? ItemFactory::get(Item::ENCHANTED_BOOK, 0, 1) : clone $before;
        if (!$before->hasEnchantments() and $after->hasEnchantments() and $after->getId() === $result->getId() and $this->levels !== null) {
            $enchantments = $after->getEnchantments();
            foreach ($enchantments as $enchantment) {
                $result->addEnchantment($enchantment);
            }
            $who->getInventory()->setItem($slot, $result);
            return true;
        }
        return false;
    }

    public function countBookshelf() : int{
        $count = 0;
        $pos = $this->getHolder();
        $level = $pos->getLevel();
        if($level === null){
            return 0;
        }
        $offsets = [
            [2, 0], [-2, 0], [0, 2], [0, -2],
            [2, 1], [2, -1], [-2, 1], [-2, -1],
            [1, 2], [-1, 2], [1, -2], [-1, -2],
            [2, 2], [-2, 2], [2, -2], [-2, -2],
        ];
        for($dy = 0; $dy <= 1; ++$dy){
            foreach($offsets as [$ox, $oz]){
                if($level->getBlockIdAt($pos->x + $ox, $pos->y + $dy, $pos->z + $oz) === Block::BOOKSHELF){
                    $midX = $pos->x + ($ox === 0 ? 0 : ($ox > 0 ? 1 : -1));
                    $midZ = $pos->z + ($oz === 0 ? 0 : ($oz > 0 ? 1 : -1));
                    if($level->getBlockIdAt($midX, $pos->y + $dy, $midZ) === Block::AIR){
                        ++$count;
                        if($count >= 15){
                            return 15;
                        }
                    }
                }
            }
        }
        return $count;
    }

    public function removeConflictEnchantment(Enchantment $enchantment, array $enchantments) : array{
        if(count($enchantments) > 0){
            foreach($enchantments as $id){
                if($id == $enchantment->getId()){
                    unset($enchantments[$id]);
                    continue;
                }

                if($id >= 0 and $id <= 4 and $enchantment->getId() >= 0 and $enchantment->getId() <= 4){
                    
                    unset($enchantments[$id]);
                    continue;
                }

                if($id >= 9 and $id <= 14 and $enchantment->getId() >= 9 and $enchantment->getId() <= 14){
                    
                    unset($enchantments[$id]);
                    continue;
                }

                if(($id === Enchantment::SILK_TOUCH) or ($id === Enchantment::FORTUNE and $enchantment->getId() === Enchantment::SILK_TOUCH)){
                    
                    unset($enchantments[$id]);
                    continue;
                }
            }
        }
        $result = [];
        if(count($enchantments) > 0){
            foreach($enchantments as $enchantment){
                $result[] = $enchantment;
            }
        }
        return $result;
    }
}

/* Based on PocketMine-MP (LGPL-3.0) */
