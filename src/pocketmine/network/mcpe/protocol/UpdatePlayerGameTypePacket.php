<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;
use pocketmine\network\mcpe\protocol\types\GameMode;

class UpdatePlayerGameTypePacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::UPDATE_PLAYER_GAME_TYPE_PACKET;

	private $gameMode;

	private $playerEntityUniqueId;

	private $tick;

	public static function create(int $gameMode, int $playerEntityUniqueId, int $tick) : self{
		$result = new self;
		$result->gameMode = $gameMode;
		$result->playerEntityUniqueId = $playerEntityUniqueId;
		$result->tick = $tick;
		return $result;
	}

	public function getGameMode() : int{ return $this->gameMode; }

	public function getPlayerEntityUniqueId() : int{ return $this->playerEntityUniqueId; }

	public function getTick() : int{ return $this->tick; }

	protected function decodePayload() : void{
		$this->gameMode = $this->getVarInt();
		$this->playerEntityUniqueId = $this->getEntityUniqueId();
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_748){
			$this->tick = $this->getUnsignedVarLong();
		}else{
		    $this->tick = $this->getUnsignedVarInt();
		}
	}

	protected function encodePayload() : void{
		$this->putVarInt($this->gameMode);
		$this->putEntityUniqueId($this->playerEntityUniqueId);
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_748){
			$this->putUnsignedVarLong($this->tick);
		}else{
	    	$this->putUnsignedVarInt($this->tick);
		}
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleUpdatePlayerGameType($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
