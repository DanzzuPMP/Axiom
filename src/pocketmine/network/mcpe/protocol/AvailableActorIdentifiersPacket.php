<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\multiversion\actor\AvailableActorIdentifiersPalette;
use pocketmine\network\mcpe\NetworkSession;

class AvailableActorIdentifiersPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::AVAILABLE_ACTOR_IDENTIFIERS_PACKET;

	public $namedtag;

	protected function decodePayload(){
		$this->namedtag = $this->getRemaining();
	}

	protected function encodePayload(){
        $this->put($this->namedtag ?? AvailableActorIdentifiersPalette::getActorIdsCache($this->getProtocol()));
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleAvailableActorIdentifiers($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
