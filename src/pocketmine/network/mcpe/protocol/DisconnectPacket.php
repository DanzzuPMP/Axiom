<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;

class DisconnectPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::DISCONNECT_PACKET;

	public $reason = 0; 
	public $hideDisconnectionScreen = false;
	public $message = "";
	public $filteredMessage = null;

	public function canBeSentBeforeLogin() : bool{
		return true;
	}

	protected function decodePayload(){
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_622){
			$this->reason = $this->getVarInt();
		}

		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
	    	$this->hideDisconnectionScreen = $this->getBool();
		}
		if($this->getProtocol() < ProtocolInfo::PROTOCOL_110){
			$this->message = $this->getProtocol() >= ProtocolInfo::PROTOCOL_90 ? $this->getString() : $this->getShortString();
		}elseif(!$this->hideDisconnectionScreen){
           if($this->getProtocol() >= ProtocolInfo::PROTOCOL_712){
               $this->message = $this->getString();
			   $this->filteredMessage = $this->getString();
           }else{
               $this->message = $this->getString();
           }
        }
	}

	protected function encodePayload(){
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_622){
			$this->putVarInt($this->reason);
		}

        if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
            $this->putBool($this->hideDisconnectionScreen);
        }
        if($this->getProtocol() < ProtocolInfo::PROTOCOL_110){
            if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
                $this->putString($this->message);
            }else{
                $this->putShortString($this->message);
            }
        }elseif(!$this->hideDisconnectionScreen){
            if($this->getProtocol() >= ProtocolInfo::PROTOCOL_712){
                $this->putString($this->message);
                $this->putString($this->filteredMessage ?? "");
            }else{
                $this->putString($this->message);
            }
		}
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleDisconnect($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
