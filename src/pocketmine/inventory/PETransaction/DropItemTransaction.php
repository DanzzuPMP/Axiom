<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\inventory\PETransaction;

use pocketmine\event\player\PlayerDropItemEvent;
use pocketmine\item\Item;
use pocketmine\Player;

class DropItemTransaction extends Transaction{

    public function __construct(Item $targetItem){
        $this->targetItem = $targetItem;
    }

	public function revert(Player $source) : void{

	}

    public function execute(TransactionQueue $transactionQueue) : bool{
        $player = $transactionQueue->getPlayer();
        $item = $this->getTargetItem();

        if($transactionQueue->getInventory()->contains($item)){
            $transactionQueue->getInventory()->removeItem($item);
        }elseif($player->isCreative(true)){
            if(Item::getCreativeItemIndex($item, $player->getProtocol()) === -1){
                return $this->error("Player transaction inventory not contains $item");
            }
        }else{
            return $this->error("Player transaction inventory not contains $item");
        }

        $ev = new PlayerDropItemEvent($player, $item);
        $ev->call();
        if($ev->isCancelled()){
            $player->getInventory()->addItem($item);
            return true;
        }

        $player->dropItem($item);
        $player->getInventory()->sendHeldItem($player);
        $player->getInventory()->sendHeldItem($player->getViewers());

        return true;
    }
}

/* Based on PocketMine-MP (LGPL-3.0) */
