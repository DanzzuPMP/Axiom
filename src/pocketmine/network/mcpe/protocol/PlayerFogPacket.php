<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;
use function count;

class PlayerFogPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::PLAYER_FOG_PACKET;

	private $fogLayers;

	public static function create(array $fogLayers) : self{
		$result = new self;
		$result->fogLayers = $fogLayers;
		return $result;
	}

	public function getFogLayers() : array{ return $this->fogLayers; }

	protected function decodePayload() : void{
		$this->fogLayers = [];
		for($i = 0, $len = $this->getUnsignedVarInt(); $i < $len; ++$i){
			$this->fogLayers[] = $this->getString();
		}
	}

	protected function encodePayload() : void{
		$this->putUnsignedVarInt(count($this->fogLayers));
		foreach($this->fogLayers as $fogLayer){
			$this->putString($fogLayer);
		}
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handlePlayerFog($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
