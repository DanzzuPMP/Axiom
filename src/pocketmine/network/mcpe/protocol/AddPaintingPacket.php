<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\math\Vector3;
use pocketmine\network\mcpe\NetworkSession;

class AddPaintingPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::ADD_PAINTING_PACKET;

	public $entityUniqueId = null;
	public $entityRuntimeId;
	public $x;
	public $y;
	public $z;
	public $direction;
	public $title;

	protected function decodePayload(){
	    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
	    	$this->entityUniqueId = $this->getEntityUniqueId();
	    }
		$this->entityRuntimeId = $this->getEntityRuntimeId();
		if ($this->getProtocol() >= ProtocolInfo::PROTOCOL_360) {
	    	$position = $this->getVector3();
	    	$this->x = $position->x;
	    	$this->y = $position->y;
	    	$this->z = $position->z;
		} else {
		    $this->getBlockPosition($this->x, $this->y, $this->z);
		}
		$this->direction = $this->getProtocol() >= ProtocolInfo::PROTOCOL_90 ? $this->getVarInt() : $this->getInt();
		$this->title = $this->getProtocol() >= ProtocolInfo::PROTOCOL_90 ? $this->getString() : $this->getShortString();
	}

	protected function encodePayload(){
	    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
	    	$this->putEntityUniqueId($this->entityUniqueId ?? $this->entityRuntimeId);
	    }
		$this->putEntityRuntimeId($this->entityRuntimeId);
		if ($this->getProtocol() >= ProtocolInfo::PROTOCOL_360) {
		    $this->putVector3(new Vector3($this->x, $this->y, $this->z));
		} else {
		    $this->putBlockPosition($this->x, $this->y, $this->z);
		}
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
		    $this->putVarInt($this->direction);
	    	$this->putString($this->title);
		}else{
		    $this->putInt($this->direction);
		    $this->putShortString($this->title);
		}
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleAddPainting($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
