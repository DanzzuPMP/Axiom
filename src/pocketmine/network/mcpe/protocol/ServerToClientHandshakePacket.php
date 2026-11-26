<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;

class ServerToClientHandshakePacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::SERVER_TO_CLIENT_HANDSHAKE_PACKET;

	public $publicKey;
	public $serverToken;

	public $jwt;

	public function canBeSentBeforeLogin() : bool{
		return true;
	}

	protected function decodePayload(){
	    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_130){
	    	$this->jwt = $this->getString();
	    }else{
	        if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
	            $this->publicKey = $this->getString();
	            $this->serverToken = $this->getString();
	        }else{
	            $this->publicKey = $this->getShortString();
	            $this->serverToken = $this->getShortString();
	        }
	    }
	}

	protected function encodePayload(){
	    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_130){
	    	$this->putString($this->jwt);
	    }else{
	        if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
	            $this->putString($this->publicKey);
	            $this->putString($this->serverToken);
	        }else{
	            $this->putShortString($this->publicKey);
	            $this->putShortString($this->serverToken);
	        }
	    }
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleServerToClientHandshake($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
