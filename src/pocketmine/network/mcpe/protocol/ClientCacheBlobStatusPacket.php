<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;
use pocketmine\utils\Binary;
use function count;
use function pack;

class ClientCacheBlobStatusPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::CLIENT_CACHE_BLOB_STATUS_PACKET;

	private $hitHashes = [];
	private $missHashes = [];

	public static function create(array $hitHashes, array $missHashes) : self{
		
		(static function(int ...$hashes){})(...$hitHashes);
		(static function(int ...$hashes){})(...$missHashes);

		$result = new self;
		$result->hitHashes = $hitHashes;
		$result->missHashes = $missHashes;
		return $result;
	}

	public function getHitHashes() : array{
		return $this->hitHashes;
	}

	public function getMissHashes() : array{
		return $this->missHashes;
	}

	protected function decodePayload() : void{
		$hitCount = $this->getUnsignedVarInt();
		$missCount = $this->getUnsignedVarInt();
		for($i = 0; $i < $hitCount; ++$i){
			$this->hitHashes[] = $this->getLLong();
		}
		for($i = 0; $i < $missCount; ++$i){
			$this->missHashes[] = $this->getLLong();
		}
	}

	protected function encodePayload() : void{
		$this->putUnsignedVarInt(count($this->hitHashes));
		$this->putUnsignedVarInt(count($this->missHashes));
		foreach($this->hitHashes as $hash){
            $this->putLLong($hash);
		}
		foreach($this->missHashes as $hash){
            $this->putLLong($hash);
		}
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleClientCacheBlobStatus($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
