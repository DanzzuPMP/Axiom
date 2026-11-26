<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;

class ContainerClosePacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::CONTAINER_CLOSE_PACKET;

	public $windowId;
	public $windowType;
	public $server = false;

	protected function decodePayload(){
		$this->windowId = $this->getByte();
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_419){
			if($this->getProtocol() >= ProtocolInfo::PROTOCOL_685){
				$this->windowType = $this->getByte();
			}
		    $this->server = $this->getBool();
		}
	}

	protected function encodePayload(){
        $this->putByte($this->windowId);
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_419){
			if($this->getProtocol() >= ProtocolInfo::PROTOCOL_685){
				$this->putByte($this->windowType);
			}
            $this->putBool($this->server);
		}
	}

	public function mustBeDecoded() : bool{
		return true;
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleContainerClose($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
