<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;
use pocketmine\network\mcpe\protocol\types\DimensionData;
use pocketmine\network\mcpe\protocol\types\DimensionNameIds;
use function count;

class DimensionDataPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::DIMENSION_DATA_PACKET;

	private array $definitions;

	public static function create(array $definitions) : self{
		$result = new self;
		$result->definitions = $definitions;
		return $result;
	}

	public function getDefinitions() : array{ return $this->definitions; }

	protected function decodePayload(){
		$this->definitions = [];

		for($i = 0, $count = $this->getUnsignedVarInt(); $i < $count; $i++){
			$dimensionNameId = $this->getString();
			$dimensionData = DimensionData::read($this);

			if(isset($this->definitions[$dimensionNameId])){
				throw new \InvalidArgumentException("Repeated dimension data for key \"$dimensionNameId\"");
			}
			if($dimensionNameId !== DimensionNameIds::OVERWORLD && $dimensionNameId !== DimensionNameIds::NETHER && $dimensionNameId !== DimensionNameIds::THE_END){
				throw new \InvalidArgumentException("Invalid dimension name ID \"$dimensionNameId\"");
			}
			$this->definitions[$dimensionNameId] = $dimensionData;
		}
	}

	protected function encodePayload(){
		$this->putUnsignedVarInt(count($this->definitions));

		foreach($this->definitions as $dimensionNameId => $definition){
			$this->putString((string) $dimensionNameId); 
			$definition->write($this);
		}
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleDimensionData($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
