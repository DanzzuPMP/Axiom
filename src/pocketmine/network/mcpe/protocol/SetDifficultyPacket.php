<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;

class SetDifficultyPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::SET_DIFFICULTY_PACKET;

	public $difficulty;

	protected function decodePayload(){
		$this->difficulty = $this->getProtocol() >= ProtocolInfo::PROTOCOL_90 ? $this->getUnsignedVarInt() : $this->getInt();
	}

	protected function encodePayload(){
	    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
	    	$this->putUnsignedVarInt($this->difficulty);
	    }else{
	        $this->putInt($this->difficulty);
	    }
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleSetDifficulty($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
