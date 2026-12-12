<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;

class TransferPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::TRANSFER_PACKET;

	public $address;
	public $port = 19132;
	public $reloadWorld = false;

	protected function decodePayload(){
		$this->address = $this->getString();
		$this->port = $this->getLShort();
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_729){
			$this->reloadWorld = $this->getBool();
		}
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_2259){
			if($this->getBool()){
				$this->getUUID(); // gatheringJoinInfo
				$this->getString();
				$this->getString();
			}
			if($this->getBool()){
				// TransferUIOptions
				for($i = 0; $i < 4; ++$i){
					if($this->getBool()){
						$this->getString();
					}
				}
				if($this->getBool()){ $this->getString(); }
				if($this->getBool()){ $this->getBool(); }
				if($this->getBool()){ $this->getLFloat(); }
			}
		}
	}

	protected function encodePayload(){
		$this->putString($this->address);
        $this->putLShort($this->port);
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_729){
			$this->putBool($this->reloadWorld);
		}
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_2259){
			$this->putBool(false); // gatheringJoinInfo
			$this->putBool(false); // uiOptions
		}
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleTransfer($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
