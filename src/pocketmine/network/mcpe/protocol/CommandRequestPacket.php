<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;
use pocketmine\network\mcpe\protocol\types\CommandOriginData;

class CommandRequestPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::COMMAND_REQUEST_PACKET;

	public $command;
	public $playerUniqueId;
	public $originData;
	public $isInternal;
    public $version = "";

	protected function decodePayload(){
		$this->command = $this->getString();
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_140){
	    	$this->originData = $this->getCommandOriginData();
	    	$this->isInternal = $this->getBool();
	    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_2225){
	    	    $this->version = $this->getString();
	    	}elseif($this->getProtocol() >= ProtocolInfo::PROTOCOL_567){
	    	    $this->version = $this->getVarInt();
	    	}
		}else{
		    $this->playerUniqueId = $this->getEntityUniqueId();
		}
	}

	protected function encodePayload(){
		$this->putString($this->command);
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_140){
	    	$this->putCommandOriginData($this->originData);
            $this->putBool($this->isInternal);
	    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_2225){
	    	    $this->putString((string) ($this->version ?? ""));
	    	}elseif($this->getProtocol() >= ProtocolInfo::PROTOCOL_567){
	    	    $this->putVarInt((int) ($this->version ?? 0));
	    	}
		}else{
		    $this->putEntityUniqueId($this->playerUniqueId);
		}
	}

	public function mustBeDecoded() : bool{
		return true;
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleCommandRequest($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
