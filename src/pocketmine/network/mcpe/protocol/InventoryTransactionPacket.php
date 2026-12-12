<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;
use pocketmine\network\mcpe\protocol\types\inventory\InventoryTransactionChangedSlotsHack;
use pocketmine\network\mcpe\protocol\types\inventory\MismatchTransactionData;
use pocketmine\network\mcpe\protocol\types\inventory\NormalTransactionData;
use pocketmine\network\mcpe\protocol\types\inventory\ReleaseItemTransactionData;
use pocketmine\network\mcpe\protocol\types\inventory\TransactionData;
use pocketmine\network\mcpe\protocol\types\inventory\UseItemOnEntityTransactionData;
use pocketmine\network\mcpe\protocol\types\inventory\UseItemTransactionData;
use pocketmine\network\mcpe\protocol\types\NetworkInventoryAction;
use UnexpectedValueException;
use function count;

class InventoryTransactionPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::INVENTORY_TRANSACTION_PACKET;

	public const TYPE_NORMAL = 0;
	public const TYPE_MISMATCH = 1;
	public const TYPE_USE_ITEM = 2;
	public const TYPE_USE_ITEM_ON_ENTITY = 3;
	public const TYPE_RELEASE_ITEM = 4;

	public $requestId;
	public $requestChangedSlots;
	public $trData;

	protected function decodePayload(){
        if($this->getProtocol() >= ProtocolInfo::PROTOCOL_2193){
            $this->requestId = $this->readLegacyItemStackRequestId();
            $this->requestChangedSlots = [];
            if($this->getBool()){
                $len = $this->getUnsignedVarInt();
                if($len > 128){
                    throw new UnexpectedValueException("Too many inventories count in inventory transaction: " . $len);
                }
                for($i = 0; $i < $len; ++$i){
                    $this->requestChangedSlots[] = InventoryTransactionChangedSlotsHack::read($this);
                }
            }
        }elseif($this->getProtocol() >= ProtocolInfo::PROTOCOL_392){
	    	$this->requestId = $this->readLegacyItemStackRequestId();
	    	$this->requestChangedSlots = [];
		    if($this->requestId !== 0){
				$len = $this->getUnsignedVarInt();
                if($len > 128){
                    throw new UnexpectedValueException("Too many inventories count in inventory transaction: " . $len);
                }
			    for($i = 0, $len; $i < $len; ++$i){
				    $this->requestChangedSlots[] = InventoryTransactionChangedSlotsHack::read($this);
			    }
		    }
        }

		$transactionType = $this->getUnsignedVarInt();

		$this->trData = match($transactionType){
			NormalTransactionData::ID => new NormalTransactionData(),
			MismatchTransactionData::ID => new MismatchTransactionData(),
			UseItemTransactionData::ID => new UseItemTransactionData(),
			UseItemOnEntityTransactionData::ID => new UseItemOnEntityTransactionData(),
			ReleaseItemTransactionData::ID => new ReleaseItemTransactionData(),
			default => throw new UnexpectedValueException("Unknown transaction type $transactionType"),
		};

		$this->trData->decode($this);
	}

	protected function encodePayload(){
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_2193){
			$this->writeLegacyItemStackRequestId($this->requestId);
			if($this->requestChangedSlots !== null && count($this->requestChangedSlots) > 0){
				$this->putBool(true);
				$this->putUnsignedVarInt(count($this->requestChangedSlots));
				foreach($this->requestChangedSlots as $changedSlots){
					$changedSlots->write($this);
				}
			}else{
				$this->putBool(false);
			}
		}elseif($this->getProtocol() >= ProtocolInfo::PROTOCOL_392){
	    	$this->writeLegacyItemStackRequestId($this->requestId);
		    if($this->requestId !== 0){
			    $this->putUnsignedVarInt(count($this->requestChangedSlots));
			    foreach($this->requestChangedSlots as $changedSlots){
				    $changedSlots->write($this);
			    }
		    }
		}

		$this->putUnsignedVarInt($this->trData->getTypeId());

		$this->trData->encode($this);
	}

	public function mustBeDecoded() : bool{
		return true;
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleInventoryTransaction($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
