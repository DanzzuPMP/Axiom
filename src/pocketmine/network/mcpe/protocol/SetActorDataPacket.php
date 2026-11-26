<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;
use pocketmine\network\mcpe\protocol\types\entity\PropertySyncData;

class SetActorDataPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::SET_ACTOR_DATA_PACKET;

	public $entityRuntimeId;
	public $metadata;
	public $syncedProperties;
	public $tick = 0;

	protected function decodePayload(){
		$this->entityRuntimeId = $this->getEntityRuntimeId();
		$this->metadata = $this->getEntityMetadata();
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_419){
		    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_557){
		        $this->syncedProperties = PropertySyncData::read($this);
		    }
		    $this->tick = $this->getUnsignedVarLong();
		}
	}

	protected function encodePayload(){
		$this->putEntityRuntimeId($this->entityRuntimeId);
		$this->putEntityMetadata($this->metadata);
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_419){
		    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_557){
		        ($this->syncedProperties ?? new PropertySyncData([], []))->write($this);
		    }
		    $this->putUnsignedVarLong($this->tick);
		}
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleSetActorData($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
