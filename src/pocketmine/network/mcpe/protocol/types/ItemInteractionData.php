<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol\types;

use pocketmine\network\mcpe\NetworkBinaryStream;
use pocketmine\network\mcpe\protocol\ProtocolInfo;
use pocketmine\network\mcpe\protocol\types\inventory\InventoryTransactionChangedSlotsHack;
use pocketmine\network\mcpe\protocol\types\inventory\UseItemTransactionData;
use function count;

final class ItemInteractionData{
    public function __construct(
        private int $requestId,
        private array $requestChangedSlots,
        private UseItemTransactionData $transactionData
    ){}

    public function getRequestId() : int{
        return $this->requestId;
    }

    public function getRequestChangedSlots() : array{
        return $this->requestChangedSlots;
    }

    public function getTransactionData() : UseItemTransactionData{
        return $this->transactionData;
    }

    public static function read(NetworkBinaryStream $in) : self{
        $requestId = $in->getVarInt();
        $requestChangedSlots = [];
        if($in->getProtocol() >= ProtocolInfo::PROTOCOL_2193){
            if($in->getBool()){
                $len = $in->getUnsignedVarInt();
                for($i = 0; $i < $len; ++$i){
                    $requestChangedSlots[] = InventoryTransactionChangedSlotsHack::read($in);
                }
            }
        }elseif($requestId !== 0){
            $len = $in->getUnsignedVarInt();
            for($i = 0; $i < $len; ++$i){
                $requestChangedSlots[] = InventoryTransactionChangedSlotsHack::read($in);
            }
        }
        $transactionData = new UseItemTransactionData();
        $transactionData->decode($in);
        return new ItemInteractionData($requestId, $requestChangedSlots, $transactionData);
    }

    public function write(NetworkBinaryStream $out) : void{
        $out->putVarInt($this->requestId);
        if($out->getProtocol() >= ProtocolInfo::PROTOCOL_2193){
            if(count($this->requestChangedSlots) > 0){
                $out->putBool(true);
                $out->putUnsignedVarInt(count($this->requestChangedSlots));
                foreach($this->requestChangedSlots as $changedSlot){
                    $changedSlot->write($out);
                }
            }else{
                $out->putBool(false);
            }
        }elseif($this->requestId !== 0){
            $out->putUnsignedVarInt(count($this->requestChangedSlots));
            foreach($this->requestChangedSlots as $changedSlot){
                $changedSlot->write($out);
            }
        }
        $this->transactionData->encode($out);
    }
}

/* Based on PocketMine-MP (LGPL-3.0) */
