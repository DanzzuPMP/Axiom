<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;
use pocketmine\utils\Binary;
use function ord;
use function strlen;

class UnknownPacket extends DataPacket{
	public const NETWORK_ID = -1; 

	public $payload;

	public function pid(){
		if(strlen($this->payload ?? "") > 0){
			return ord($this->payload[0]);
		}
		if(strlen($this->buffer ?? "") > 0){
			$offset = 0;
			try{
				return Binary::readUnsignedVarInt($this->buffer, $offset) & self::PID_MASK;
			}catch(\Throwable $e){
				return ord($this->buffer[0]);
			}
		}
		return self::NETWORK_ID;
	}

	public function getName() : string{
		return "unknown packet";
	}

	public function decode(){
		$this->payload = $this->getRemaining();
	}

	public function encode(){
		
		$this->put($this->payload);
	}

	public function handle(NetworkSession $session) : bool{
		return false;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
