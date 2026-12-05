<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;

class SetSpawnPositionPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::SET_SPAWN_POSITION_PACKET;

	public const TYPE_PLAYER_SPAWN = 0;
	public const TYPE_WORLD_SPAWN = 1;

	public $spawnType;
	public $x;
	public $y;
	public $z;
	public $dimension;
	public $x2;
	public $y2;
	public $z2;
	public $spawnForced;

	protected function decodePayload(){
		if($this->getProtocol() < ProtocolInfo::PROTOCOL_81){
			$this->getBlockPosition($this->x, $this->y, $this->z);
			return;
		}
		$this->spawnType = $this->getVarInt();
		$this->getBlockPosition($this->x, $this->y, $this->z);
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_401){
	    	$this->dimension = $this->getVarInt();
	    	$this->getBlockPosition($this->x2, $this->y2, $this->z2);
		}else{
	    	$this->spawnForced = $this->getBool();
		}
	}

	protected function encodePayload(){
		if($this->getProtocol() < ProtocolInfo::PROTOCOL_81){
			$this->putBlockPosition($this->x, $this->y, $this->z);
			return;
		}
		$this->putVarInt($this->spawnType);
		$this->putBlockPosition($this->x, $this->y, $this->z);
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_401){
	    	$this->putVarInt($this->dimension);
	    	$this->putBlockPosition($this->x2, $this->y2, $this->z2);
		}else{
            $this->putBool($this->spawnForced);
		}
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleSetSpawnPosition($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
