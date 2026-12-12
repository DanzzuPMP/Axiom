<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;
use pocketmine\network\mcpe\protocol\types\ChunkPosition;
use pocketmine\network\mcpe\protocol\types\DimensionIds;
use function count;
use function strlen;

class LevelChunkPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::LEVEL_CHUNK_PACKET;

	public const ORDER_COLUMNS = 0;
	public const ORDER_LAYERED = 1;

    private $chunkPosition;
    private $order = self::ORDER_COLUMNS;
	private $dimensionId;
	private $subChunkCount;
	private $subChunkRequestLimit = null;
	private $cacheEnabled;
	private $usedBlobHashes = [];
	private $extraPayload;
	private $clientBiomeUpdate = false;

    
    private const MAX_BLOB_HASHES = 64;

	public static function withoutCache(ChunkPosition $chunkPosition, int $order, int $dimensionId, int $subChunkCount, string $payload, ?int $subChunkRequestLimit = null, bool $clientBiomeUpdate = false) : self{
		$result = new self;
		$result->chunkPosition = $chunkPosition;
		$result->order = $order;
		$result->dimensionId = $dimensionId;
		$result->subChunkCount = $subChunkCount;
		$result->extraPayload = $payload;
		$result->subChunkRequestLimit = $subChunkRequestLimit;
		$result->clientBiomeUpdate = $clientBiomeUpdate;

		$result->cacheEnabled = false;

		return $result;
	}

	public static function withCache(ChunkPosition $chunkPosition, int $order, int $dimensionId, int $subChunkCount, array $usedBlobHashes, string $extraPayload, ?int $subChunkRequestLimit = null, bool $clientBiomeUpdate = false) : self{
		(static function(int ...$hashes){})(...$usedBlobHashes);
		$result = new self;
		$result->chunkPosition = $chunkPosition;
		$result->order = $order;
		$result->dimensionId = $dimensionId;
		$result->subChunkCount = $subChunkCount;
		$result->extraPayload = $extraPayload;
		$result->subChunkRequestLimit = $subChunkRequestLimit;
		$result->clientBiomeUpdate = $clientBiomeUpdate;

		$result->cacheEnabled = true;
		$result->usedBlobHashes = $usedBlobHashes;

		return $result;
	}

    public function getChunkPosition() : ChunkPosition{
        return $this->chunkPosition;
    }

	public function getOrder() : int{
		return $this->order;
	}

	public function getDimensionId() : int{
		return $this->dimensionId;
	}

	public function getSubChunkCount() : int{
		return $this->subChunkCount;
	}

	public function isCacheEnabled() : bool{
		return $this->cacheEnabled;
	}

	public function getUsedBlobHashes() : array{
		return $this->usedBlobHashes;
	}

	public function getExtraPayload() : string{
		return $this->extraPayload;
	}

	public function getSubChunkRequestLimit() : ?int{
		return $this->subChunkRequestLimit;
	}

	public function setSubChunkRequestLimit(?int $subChunkRequestLimit) : void{
		$this->subChunkRequestLimit = $subChunkRequestLimit;
	}

	public function isClientBiomeUpdate() : bool{
		return $this->clientBiomeUpdate;
	}

	public function setClientBiomeUpdate(bool $clientBiomeUpdate) : void{
		$this->clientBiomeUpdate = $clientBiomeUpdate;
	}

	protected function decodePayload() : void{
		$this->chunkPosition = ChunkPosition::read($this);
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_2193){
			$this->dimensionId = $this->getVarInt();
			$this->subChunkCount = $this->getUnsignedVarInt();
			if($this->getBool()){
				$this->subChunkRequestLimit = $this->getVarInt();
			}else{
				$this->subChunkRequestLimit = null;
			}
			$this->cacheEnabled = $this->getBool();
			$count = $this->getUnsignedVarInt();
			if($count > self::MAX_BLOB_HASHES){
				throw new \InvalidArgumentException("Expected at most " . self::MAX_BLOB_HASHES . " blob hashes, got " . $count);
			}
			$this->usedBlobHashes = [];
			for($i = 0; $i < $count; ++$i){
				$this->usedBlobHashes[] = $this->getLLong();
			}
			$this->extraPayload = $this->getString();
			if($this->getProtocol() >= ProtocolInfo::PROTOCOL_2225){
				$this->clientBiomeUpdate = $this->getBool();
			}
			return;
		}

	    if($this->getProtocol() < ProtocolInfo::PROTOCOL_92){
	        $this->order = $this->getByte();
	    }
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_360){
			if($this->getProtocol() >= ProtocolInfo::PROTOCOL_649){
		    	$this->dimensionId = $this->getVarInt();
			}
	    	$this->subChunkCount = $this->getUnsignedVarInt();
	    	$this->cacheEnabled = $this->getBool();
	    	if($this->cacheEnabled){
				$count = $this->getUnsignedVarInt();
				if($count > self::MAX_BLOB_HASHES){
					throw new \InvalidArgumentException("Expected at most " . self::MAX_BLOB_HASHES . " blob hashes, got " . $count);
				}
				for($i = 0; $i < $count; ++$i){
			    	$this->usedBlobHashes[] = $this->getLLong();
		    	}
		    }
		}
		$this->extraPayload = $this->getProtocol() >= ProtocolInfo::PROTOCOL_90 ? $this->getString() : $this->get($this->getInt());
	}

	protected function encodePayload() : void{
		$this->chunkPosition->write($this);
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_2193){
			$this->putVarInt($this->dimensionId);
			$this->putUnsignedVarInt($this->subChunkCount);
			if($this->subChunkRequestLimit !== null){
				$this->putBool(true);
				$this->putVarInt($this->subChunkRequestLimit);
			}else{
				$this->putBool(false);
			}
			$this->putBool($this->cacheEnabled);
			$this->putUnsignedVarInt(count($this->usedBlobHashes));
			foreach($this->usedBlobHashes as $hash){
				$this->putLLong($hash);
			}
			$this->putString($this->extraPayload);
			if($this->getProtocol() >= ProtocolInfo::PROTOCOL_2225){
				$this->putBool($this->clientBiomeUpdate);
			}
			return;
		}

	    if($this->getProtocol() < ProtocolInfo::PROTOCOL_92){
	        $this->putByte($this->order);
	    }
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_360){
			if($this->getProtocol() >= ProtocolInfo::PROTOCOL_649){
				$this->putVarInt($this->dimensionId);
			}
	    	$this->putUnsignedVarInt($this->subChunkCount);
            $this->putBool($this->cacheEnabled);
	    	if($this->cacheEnabled){
		    	$this->putUnsignedVarInt(count($this->usedBlobHashes));
		    	foreach($this->usedBlobHashes as $hash){
                    $this->putLLong($hash);
		    	}
			}
		}
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
	    	$this->putString($this->extraPayload);
		}else{
		    $this->putInt(strlen($this->extraPayload));
		    $this->put($this->extraPayload);
		}
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleLevelChunk($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
