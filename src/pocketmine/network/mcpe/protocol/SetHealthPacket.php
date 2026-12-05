<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;

class SetHealthPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::SET_HEALTH_PACKET;

	public $health;

	protected function decodePayload(){
		if($this->getProtocol() < ProtocolInfo::PROTOCOL_90){
			$this->health = $this->getInt();
			return;
		}
		$this->health = $this->getVarInt();
	}

	protected function encodePayload(){
		if($this->getProtocol() < ProtocolInfo::PROTOCOL_90){
			$this->putInt($this->health);
			return;
		}
		$this->putVarInt($this->health);
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleSetHealth($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
