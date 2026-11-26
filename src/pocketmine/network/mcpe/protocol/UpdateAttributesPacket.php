<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\entity\Attribute;
use pocketmine\network\mcpe\NetworkSession;

class UpdateAttributesPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::UPDATE_ATTRIBUTES_PACKET;

	public $entityRuntimeId;
	public $entries = [];
	public $tick = 0;

	protected function decodePayload(){
		$this->entityRuntimeId = $this->getEntityRuntimeId();
		$this->entries = $this->getAttributeList();
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_419){
		    $this->tick = $this->getUnsignedVarLong();
		}
	}

	protected function encodePayload(){
		$this->putEntityRuntimeId($this->entityRuntimeId);
		$this->putAttributeList(...$this->entries);
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_419){
		    $this->putUnsignedVarLong($this->tick);
		}
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleUpdateAttributes($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
