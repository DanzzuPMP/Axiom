<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;
use pocketmine\utils\UUID;
use function count;

class EmoteListPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::EMOTE_LIST_PACKET;

	private $playerEntityRuntimeId;
	private $emoteIds;

	public static function create(int $playerEntityRuntimeId, array $emoteIds) : self{
		$result = new self;
		$result->playerEntityRuntimeId = $playerEntityRuntimeId;
		$result->emoteIds = $emoteIds;
		return $result;
	}

	public function getPlayerEntityRuntimeId() : int{ return $this->playerEntityRuntimeId; }

	public function getEmoteIds() : array{ return $this->emoteIds; }

	protected function decodePayload() : void{
		$this->playerEntityRuntimeId = $this->getEntityRuntimeId();
		$this->emoteIds = [];
		for($i = 0, $len = $this->getUnsignedVarInt(); $i < $len; ++$i){
			$this->emoteIds[] = $this->getUUID();
		}
	}

	protected function encodePayload() : void{
		$this->putEntityRuntimeId($this->playerEntityRuntimeId);
		$this->putUnsignedVarInt(count($this->emoteIds));
		foreach($this->emoteIds as $emoteId){
			$this->putUUID($emoteId);
		}
	}

	public function mustBeDecoded() : bool{
		return true;
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleEmoteList($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
