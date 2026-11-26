<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;

class StopSoundPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::STOP_SOUND_PACKET;

	public $soundName;
	public $stopAll;
	public $stopLegacyMusic = false;

	protected function decodePayload(){
		$this->soundName = $this->getString();
        $this->stopAll = $this->getBool();
        if($this->getProtocol() >= ProtocolInfo::PROTOCOL_712){
            $this->stopLegacyMusic = $this->getBool();
        }
	}

	protected function encodePayload(){
		$this->putString($this->soundName);
        $this->putBool($this->stopAll);
        if($this->getProtocol() >= ProtocolInfo::PROTOCOL_712){
            $this->putBool($this->stopLegacyMusic);
        }
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleStopSound($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
