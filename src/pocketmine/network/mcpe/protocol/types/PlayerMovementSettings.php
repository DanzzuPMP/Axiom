<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol\types;

use pocketmine\network\mcpe\NetworkBinaryStream;
use pocketmine\network\mcpe\protocol\ProtocolInfo;

final class PlayerMovementSettings{
	private $movementType;
	private $rewindHistorySize;
	private $serverAuthoritativeBlockBreaking;

	public function __construct(ServerAuthMovementMode $movementType, int $rewindHistorySize, bool $serverAuthoritativeBlockBreaking){
		$this->movementType = $movementType;
		$this->rewindHistorySize = $rewindHistorySize;
		
		$this->serverAuthoritativeBlockBreaking = $serverAuthoritativeBlockBreaking;
	}

	public function getMovementType() : ServerAuthMovementMode{ return $this->movementType; }

	public function getRewindHistorySize() : int{ return $this->rewindHistorySize; }

	public function isServerAuthoritativeBlockBreaking() : bool{ return $this->serverAuthoritativeBlockBreaking; }

	public static function read(NetworkBinaryStream $in) : self{
		if($in->getProtocol() < ProtocolInfo::PROTOCOL_712){
			$movementType = ServerAuthMovementMode::fromPacket($in->getVarInt());
		}
		if($in->getProtocol() >= ProtocolInfo::PROTOCOL_428){
	    	$rewindHistorySize = $in->getVarInt();
	    	$serverAuthBlockBreaking = $in->getBool();
    	}
		return new self($movementType ?? ServerAuthMovementMode::SERVER_AUTHORITATIVE_V3, $rewindHistorySize ?? 0, $serverAuthBlockBreaking ?? false);
	}

	public function write(NetworkBinaryStream $out) : void{
		if($out->getProtocol() < ProtocolInfo::PROTOCOL_712){
			$out->putVarInt($this->movementType->value);
		}
		if($out->getProtocol() >= ProtocolInfo::PROTOCOL_428){
	    	$out->putVarInt($this->rewindHistorySize);
	    	$out->putBool($this->serverAuthoritativeBlockBreaking);
		}
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
