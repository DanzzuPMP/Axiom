<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;
use pocketmine\network\mcpe\protocol\types\WindowTypes;
use function chr;
use function ord;

class UpdateTradePacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::UPDATE_TRADE_PACKET;

	

	public $windowId;
	public $windowType = WindowTypes::TRADING; 
	public $thisIsAlwaysZero = 0; 
	public $uvarint;
	public $tradeTier;
	public $traderEid;
	public $playerEid;
	public $displayName;
	public $isWilling;
	public $isV2Trading;
	public $offers;

	protected function decodePayload(){
		$this->windowId = $this->getByte();
		$this->windowType = $this->getByte();
		$this->thisIsAlwaysZero = $this->getVarInt();
		if($this->getProtocol() < ProtocolInfo::PROTOCOL_350){
		    $this->uvarint = $this->getVarInt();
		    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_310){
		        $this->tradeTier = $this->getVarInt();
		    }
            $this->isWilling = $this->getBool();
		}else{
		    $this->tradeTier = $this->getVarInt();
		}
		$this->traderEid = $this->getEntityUniqueId();
		$this->playerEid = $this->getEntityUniqueId();
		$this->displayName = $this->getString();
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_350){
            $this->isWilling = $this->getBool();
            $this->isV2Trading = $this->getBool();
		}
		$this->offers = $this->getRemaining();
	}

	protected function encodePayload(){
        $this->putByte($this->windowId);
        $this->putByte($this->windowType);
		$this->putVarInt($this->thisIsAlwaysZero);
		if($this->getProtocol() < ProtocolInfo::PROTOCOL_350){
		    $this->putVarInt($this->uvarint);
		    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_310){
		        $this->putVarInt($this->tradeTier);
		    }

            $this->putBool($this->isWilling);
		}else{
	    	$this->putVarInt($this->tradeTier);
		}
		$this->putEntityUniqueId($this->traderEid);
		$this->putEntityUniqueId($this->playerEid);
		$this->putString($this->displayName);
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_350){
            $this->putBool($this->isWilling);
            $this->putBool($this->isV2Trading);
		}
        $this->put($this->offers);
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleUpdateTrade($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
