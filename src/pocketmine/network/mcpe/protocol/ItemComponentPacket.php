<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\nbt\NetworkLittleEndianNBTStream;
use pocketmine\network\mcpe\NetworkSession;
use pocketmine\network\mcpe\protocol\types\ItemComponentPacketEntry;
use function count;

class ItemComponentPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::ITEM_COMPONENT_PACKET;

	private $entries;

	public static function create(array $entries) : self{
		$result = new self;
		$result->entries = $entries;
		return $result;
	}

	public function getEntries() : array{ return $this->entries; }

	protected function decodePayload() : void{
		$this->entries = [];
		for($i = 0, $len = $this->getUnsignedVarInt(); $i < $len; ++$i){
			$name = $this->getString();
			$nbt = $this->getNbtCompoundRoot();
			$this->entries[] = new ItemComponentPacketEntry($name, $nbt);
		}
	}

	protected function encodePayload() : void{
		$this->putUnsignedVarInt(count($this->entries));
		foreach($this->entries as $entry){
			$this->putString($entry->getName());
			($this->buffer .= (new NetworkLittleEndianNBTStream())->write($entry->getComponentNbt()));
		}
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleItemComponent($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
