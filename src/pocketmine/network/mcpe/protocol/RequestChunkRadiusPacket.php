<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;
use function chr;
use function ord;

class RequestChunkRadiusPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::REQUEST_CHUNK_RADIUS_PACKET;

	public $radius;
	public $maxRadius;

	protected function decodePayload(){
		$this->radius = $this->getProtocol() >= ProtocolInfo::PROTOCOL_90 ? $this->getVarInt() : $this->getInt();
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_582){
			$this->maxRadius = ord($this->get(1));
		}
	}

	protected function encodePayload(){
	    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
	    	$this->putVarInt($this->radius);
	    }else{
	        $this->putInt($this->radius);
	    }
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_582){
            $this->putByte($this->maxRadius);
		}
	}

	public function mustBeDecoded() : bool{
		return true;
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleRequestChunkRadius($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
