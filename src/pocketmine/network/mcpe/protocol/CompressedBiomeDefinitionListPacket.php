<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;

class CompressedBiomeDefinitionListPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::COMPRESSED_BIOME_DEFINITION_LIST_PACKET;

	private $payload;

	public static function create(string $payload) : self{
		$result = new self;
		$result->payload = $payload;
		return $result;
	}

	public function getPayload() : string{ return $this->payload; }

	protected function decodePayload(){
		$this->payload = $this->getString();
	}

	protected function encodePayload(){
		$this->putString($this->payload);
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleCompressedBiomeDefinitionList($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
