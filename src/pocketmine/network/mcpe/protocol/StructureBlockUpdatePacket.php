<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;
use pocketmine\network\mcpe\protocol\types\StructureEditorData;

class StructureBlockUpdatePacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::STRUCTURE_BLOCK_UPDATE_PACKET;

	public $x;
	public $y;
	public $z;
	public $structureEditorData;
	public $isPowered;
	public $waterlogged;

	protected function decodePayload(){
		$this->getBlockPosition($this->x, $this->y, $this->z);
		$this->structureEditorData = $this->getStructureEditorData();
        $this->isPowered = $this->getBool();
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_553){
            $this->waterlogged = $this->getBool();
		}
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_2259){
			$this->getBool(); // keepStructureVoid
		}
	}

	protected function encodePayload(){
		$this->putBlockPosition($this->x, $this->y, $this->z);
		$this->putStructureEditorData($this->structureEditorData);
        $this->putBool($this->isPowered);
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_553){
            $this->putBool($this->waterlogged);
		}
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_2259){
			$this->putBool(false); // keepStructureVoid
		}
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleStructureBlockUpdate($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
