<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\item\Item;
use pocketmine\item\ItemFactory;
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\NetworkSession;

class AddItemActorPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::ADD_ITEM_ACTOR_PACKET;

	public $entityUniqueId = null; 
	public $entityRuntimeId;
	public $item;
	public $position;
	public $motion;
	public $metadata = [];
	public $isFromFishing = false;

	protected function decodePayload(){
	    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
	    	$this->entityUniqueId = $this->getEntityUniqueId();
	    }
		$this->entityRuntimeId = $this->getEntityRuntimeId();
		$this->item = $this->getSlot();
		$this->position = $this->getVector3();
		$this->motion = $this->getVector3();
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_110){
	    	$this->metadata = $this->getEntityMetadata();
	    	if($this->getProtocol() !== ProtocolInfo::PROTOCOL_201 && $this->getProtocol() >= ProtocolInfo::PROTOCOL_200){
	        	$this->isFromFishing = $this->getBool();
			}
		}
	}

	protected function encodePayload(){
	    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
	    	$this->putEntityUniqueId($this->entityUniqueId ?? $this->entityRuntimeId);
	    }
		$this->putEntityRuntimeId($this->entityRuntimeId);
		$this->putSlot(ItemFactory::sanitizeItemFor015($this->item));
		$this->putVector3($this->position);
		$this->putVector3Nullable($this->motion);
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_110){
	    	$this->putEntityMetadata($this->metadata);
	    	if($this->getProtocol() !== ProtocolInfo::PROTOCOL_201 && $this->getProtocol() >= ProtocolInfo::PROTOCOL_200){
                $this->putBool($this->isFromFishing);
			}
		}
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleAddItemActor($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
