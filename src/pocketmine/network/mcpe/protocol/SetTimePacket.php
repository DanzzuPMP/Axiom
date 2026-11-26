<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;

class SetTimePacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::SET_TIME_PACKET;

	public $time;
	public $started = true;

	protected function decodePayload(){
		$this->time = $this->getProtocol() >= ProtocolInfo::PROTOCOL_90 ? $this->getVarInt() : $this->getInt();
		if($this->getProtocol() < ProtocolInfo::PROTOCOL_110){
			$this->started = $this->getBool();
		}
	}

	protected function encodePayload(){
	    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
	    	$this->putVarInt($this->time);
	    }else{
	        $this->putInt($this->time);
	    }
		if($this->getProtocol() < ProtocolInfo::PROTOCOL_110){
            $this->putBool($this->started);
		}
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleSetTime($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
