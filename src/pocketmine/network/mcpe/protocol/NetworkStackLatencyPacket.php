<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;
use pocketmine\utils\Binary;
use function pack;

class NetworkStackLatencyPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::NETWORK_STACK_LATENCY_PACKET;

	public $timestamp;
	public $needResponse;

	protected function decodePayload(){
		$this->timestamp = $this->getLLong();
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_332){
	    	$this->needResponse = $this->getBool();
		}
	}

	protected function encodePayload(){
        $this->putLLong($this->timestamp);
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_332){
            $this->putBool($this->needResponse);
		}
	}

	public function mustBeDecoded() : bool{
		return true;
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleNetworkStackLatency($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
