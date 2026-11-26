<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;
use pocketmine\network\mcpe\protocol\types\FeatureRegistryPacketEntry;
use function count;

class FeatureRegistryPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::FEATURE_REGISTRY_PACKET;

	private array $entries;

	public static function create(array $entries) : self{
		$result = new self;
		$result->entries = $entries;
		return $result;
	}

	public function getEntries() : array{ return $this->entries; }

	protected function decodePayload(){
		for($this->entries = [], $i = 0, $count = $this->getUnsignedVarInt(); $i < $count; $i++){
			$this->entries[] = FeatureRegistryPacketEntry::read($this);
		}
	}

	protected function encodePayload(){
		$this->putUnsignedVarInt(count($this->entries));
		foreach($this->entries as $entry){
			$entry->write($this);
		}
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleFeatureRegistry($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
