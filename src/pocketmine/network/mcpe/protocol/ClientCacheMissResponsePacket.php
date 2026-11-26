<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;
use pocketmine\network\mcpe\protocol\types\ChunkCacheBlob;
use pocketmine\utils\Binary;
use function count;
use function pack;

class ClientCacheMissResponsePacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::CLIENT_CACHE_MISS_RESPONSE_PACKET;

	private $blobs = [];

	public static function create(array $blobs) : self{
		
		(static function(ChunkCacheBlob ...$blobs){})(...$blobs);

		$result = new self;
		$result->blobs = $blobs;
		return $result;
	}

	public function getBlobs() : array{
		return $this->blobs;
	}

	protected function decodePayload() : void{
		for($i = 0, $count = $this->getUnsignedVarInt(); $i < $count; ++$i){
			$hash = $this->getLLong();
			$payload = $this->getString();
			$this->blobs[] = new ChunkCacheBlob($hash, $payload);
		}
	}

	protected function encodePayload() : void{
		$this->putUnsignedVarInt(count($this->blobs));
		foreach($this->blobs as $blob){
            $this->putLLong($blob->getHash());
			$this->putString($blob->getPayload());
		}
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleClientCacheMissResponse($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
