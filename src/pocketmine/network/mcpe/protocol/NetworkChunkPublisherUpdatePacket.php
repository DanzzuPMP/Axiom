<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;
use pocketmine\network\mcpe\protocol\types\ChunkPosition;
use function count;

class NetworkChunkPublisherUpdatePacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::NETWORK_CHUNK_PUBLISHER_UPDATE_PACKET;

	public $x;
	public $y;
	public $z;
	public $radius;
	public $savedChunks = [];

	public const MAX_SAVED_CHUNKS = 9216;

	protected function decodePayload(){
		$this->getSignedBlockPosition($this->x, $this->y, $this->z);
		$this->radius = $this->getUnsignedVarInt();
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_544){
			$count = $this->getLInt();
			if($count > self::MAX_SAVED_CHUNKS){
				throw new \InvalidArgumentException("Expected at most " . self::MAX_SAVED_CHUNKS . " saved chunks, got " . $count);
			}
			for($i = 0, $this->savedChunks = []; $i < $count; $i++){
		    	$this->savedChunks[] = ChunkPosition::read($this);
	    	}
		}
	}

	protected function encodePayload(){
		$this->putSignedBlockPosition($this->x, $this->y, $this->z);
		$this->putUnsignedVarInt($this->radius);
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_544){
	    	$this->putLInt(count($this->savedChunks));
	    	foreach($this->savedChunks as $chunk){
	    	    $chunk->write($this);
	    	}
		}
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleNetworkChunkPublisherUpdate($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
