<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;

class PhotoTransferPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::PHOTO_TRANSFER_PACKET;

	public $photoName;
	public $photoData;
	public $bookId; 
    public $type;
    public $sourceType;
    public $ownerEntityUniqueId;
    public $newPhotoName; 

	protected function decodePayload(){
		$this->photoName = $this->getString();
		$this->photoData = $this->getString();
		$this->bookId = $this->getString();
        if($this->getProtocol() >= ProtocolInfo::PROTOCOL_465){
            $this->type = $this->getByte();
            $this->sourceType = $this->getByte();
            $this->ownerEntityUniqueId = $this->getLLong(); 
            $this->newPhotoName = $this->getString();
        }
	}

	protected function encodePayload(){
		$this->putString($this->photoName);
		$this->putString($this->photoData);
		$this->putString($this->bookId);
        if($this->getProtocol() >= ProtocolInfo::PROTOCOL_465){
            $this->putByte($this->type);
            $this->putByte($this->sourceType);
            $this->putLLong($this->ownerEntityUniqueId);
            $this->putString($this->newPhotoName);
        }
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handlePhotoTransfer($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
