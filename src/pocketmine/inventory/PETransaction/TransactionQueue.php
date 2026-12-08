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
use pocketmine\inventory\Inventory;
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

    public function purgeInventory(Inventory $inventory) : void{
        if($this->transactionQueue->isEmpty()){
            return;
        }
        $retained = new SplQueue();
        while(!$this->transactionQueue->isEmpty()){
            $tx = $this->transactionQueue->dequeue();
            if($tx->getInventory() !== $inventory){
                $retained->enqueue($tx);
            }
        }
        $this->transactionQueue = $retained;
    }

    public function onCloseWindow() : void{
        while(!$this->transactionQueue->isEmpty()){
            $tx = $this->transactionQueue->dequeue();
            $inv = $tx->getInventory();
            if($inv instanceof ContainerInventory && !$inv->isAccessibleBy($this->player)){
                $tx->revert($this->player);
                continue;
            }
            $tx->execute($this);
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
      $targetInv = $transaction->getInventory();

      if($targetInv instanceof ContainerInventory && !$targetInv->isAccessibleBy($this->player)){
        $failed[] = $transaction;
        continue;
      }

      if(!$transaction instanceof DropItemTransaction){
        if($targetInv instanceof ContainerInventory || $targetInv instanceof PlayerInventory){
          ($event = new InventoryClickEvent($targetInv, $this->player, $transaction->getSlot(), $targetInv->getItem($transaction->getSlot())))->call();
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
        if($targetInv instanceof ContainerInventory || $transaction->addFailure() >= self::DEFAULT_ALLOWED_RETRIES){
          /* Never retry broken/inaccessible container transactions across ticks. */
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
