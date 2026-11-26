<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;
use pocketmine\network\mcpe\protocol\types\TrimMaterial;
use pocketmine\network\mcpe\protocol\types\TrimPattern;
use function count;

class TrimDataPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::TRIM_DATA_PACKET;

	private $trimPatterns;
	private $trimMaterials;

	public static function create(array $trimPatterns, array $trimMaterials) : self{
		$result = new self;
		$result->trimPatterns = $trimPatterns;
		$result->trimMaterials = $trimMaterials;
		return $result;
	}

	public function getTrimPatterns() : array{ return $this->trimPatterns; }

	public function getTrimMaterials() : array{ return $this->trimMaterials; }

	protected function decodePayload(){
		$this->trimPatterns = [];
		for($i = 0, $count = $this->getUnsignedVarInt(); $i < $count; ++$i){
			$this->trimPatterns[] = TrimPattern::read($this);
		}
		$this->trimMaterials = [];
		for($i = 0, $count = $this->getUnsignedVarInt(); $i < $count; ++$i){
			$this->trimMaterials[] = TrimMaterial::read($this);
		}
	}

	protected function encodePayload(){
		$this->putUnsignedVarInt(count($this->trimPatterns));
		foreach($this->trimPatterns as $trimPattern){
			$trimPattern->write($this);
		}
		$this->putUnsignedVarInt(count($this->trimMaterials));
		foreach($this->trimMaterials as $trimMaterial){
			$trimMaterial->write($this);
		}
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleTrimData($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
