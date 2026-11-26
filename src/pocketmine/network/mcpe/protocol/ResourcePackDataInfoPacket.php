<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;
use pocketmine\network\mcpe\protocol\types\ResourcePackType;
use pocketmine\utils\Binary;
use function pack;
use function unpack;

class ResourcePackDataInfoPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::RESOURCE_PACK_DATA_INFO_PACKET;

	public $packId;
	public $maxChunkSize;
	public $chunkCount;
	public $compressedPackSize;
	public $sha256;
	public $isPremium = false;
	public $packType = ResourcePackType::RESOURCES; 

	protected function decodePayload(){
		$this->packId = $this->getString();
		$this->maxChunkSize = $this->getLInt();
		$this->chunkCount = $this->getLInt();
		$this->compressedPackSize = $this->getLLong();
		$this->sha256 = $this->getString();
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_360){
	    	$this->isPremium = $this->getBool();
	    	$this->packType = $this->getByte();
		}
	}

	protected function encodePayload(){
		$this->putString($this->packId);
        $this->putLInt($this->maxChunkSize);
        $this->putLInt($this->chunkCount);
        $this->putLLong($this->compressedPackSize);
		$this->putString($this->sha256);
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_360){
            $this->putBool($this->isPremium);
	    	$this->putByte($this->packType);
		}
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleResourcePackDataInfo($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
