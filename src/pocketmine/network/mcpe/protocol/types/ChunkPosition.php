<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol\types;

use pocketmine\network\mcpe\NetworkBinaryStream;
use pocketmine\network\mcpe\protocol\ProtocolInfo;

final class ChunkPosition{

	public function __construct(
		private int $x,
		private int $z
	){}

	public function getX() : int{ return $this->x; }

	public function getZ() : int{ return $this->z; }

	public static function read(NetworkBinaryStream $in) : self{
	    if($in->getProtocol() >= ProtocolInfo::PROTOCOL_90){
	    	$x = $in->getVarInt();
	    	$z = $in->getVarInt();
	    }else{
	        $x = $in->getInt();
	        $z = $in->getInt();
	    }

		return new self($x, $z);
	}

	public function write(NetworkBinaryStream $out) : void{
	    if($out->getProtocol() >= ProtocolInfo::PROTOCOL_90){
	    	$out->putVarInt($this->x);
	    	$out->putVarInt($this->z);
	    }else{
	    	$out->putInt($this->x);
	    	$out->putInt($this->z);
	    }
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
