<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\inventory\PETransaction;

use pocketmine\event\inventory\InventoryClickEvent;
use pocketmine\event\inventory\InventoryTransactionEvent;
use pocketmine\inventory\ContainerInventory;
use pocketmine\inventory\CraftingGrid;
use pocketmine\inventory\PlayerInventory;
use pocketmine\Player;
use SplQueue;
use function get_class;

class TransactionQueue{
    public const DEFAULT_ALLOWED_RETRIES = 5;

    protected $player;
    protected $transactionQueue;
    protected $transactionInventory;

    public function __construct(Player $player){
        $this->player = $player;
        $this->transactionInventory = new class($player, 6) extends CraftingGrid{};
        $this->transactionQueue = new SplQueue();
    }

    public function getPlayer() : Player{
        return $this->player;
    }

    public function getSource() : Player{
        return $this->player;
    }

    public function getTransactions() : ?SplQueue{
    	return $this->transactionQueue;
    }

    public function getInventory() : CraftingGrid{
        return $this->transactionInventory;
    }

    public function addTransaction(Transaction $transaction) : void{
        $this->transactionQueue->enqueue($transaction);
    }

    public function onCloseWindow() : void{
        while(!$this->transactionQueue->isEmpty()){
            $this->transactionQueue->dequeue()->execute($this);
        }

        foreach($this->transactionInventory->getContents() as $item){
            $this->transactionInventory->removeItem($item);
            $this->player->getInventory()->addItem($item);
        }
    }

  public function execute() : void{
    $failed = [];

    if($this->transactionQueue->isEmpty()){
      return;
    }

    ($ev = new InventoryTransactionEvent($this))->call();

    while(!$this->transactionQueue->isEmpty()){
      $transaction = $this->transactionQueue->dequeue();

      if(!$transaction instanceof DropItemTransaction){
        if($transaction->getInventory() instanceof ContainerInventory || $transaction->getInventory() instanceof PlayerInventory){
          ($event = new InventoryClickEvent($transaction->getInventory(), $this->player, $transaction->getSlot(), $transaction->getInventory()->getItem($transaction->getSlot())))->call();
          if($event->isCancelled()){
            $ev->setCancelled();
          }
        }
      }

      if($ev->isCancelled()){
        $transaction->revert($this->player); 
        continue;
      }elseif(!$transaction->execute($this)){
        $this->player->getServer()->getLogger()->debug("Can't execute " . get_class($transaction) . ": " . $transaction->getLastError());
        if($transaction->addFailure() >= self::DEFAULT_ALLOWED_RETRIES){
          /* Transaction failed completely after several retries, hold onto it to send a slot update */
          $failed[] = $transaction;
        }else{
          
          $this->addTransaction($transaction);
        }
        continue;
      }
    }

    foreach($failed as $f){
      $f->revert($this->player);
    }
  }
}

/* Based on PocketMine-MP (LGPL-3.0) */
