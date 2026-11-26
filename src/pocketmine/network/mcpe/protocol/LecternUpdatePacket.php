<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;
use function chr;
use function ord;

class LecternUpdatePacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::LECTERN_UPDATE_PACKET;

	public $page;
	public $totalPages;
	public $x;
	public $y;
	public $z;
	public $dropBook;

	protected function decodePayload() : void{
		$this->page = $this->getByte();
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_350){
	    	$this->totalPages = $this->getByte();
    	}
		$this->getBlockPosition($this->x, $this->y, $this->z);
		if($this->getProtocol() < ProtocolInfo::PROTOCOL_662){
	    	$this->dropBook = $this->getBool();
		}
	}

	protected function encodePayload() : void{
        $this->putByte($this->page);
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_350){
            $this->putByte($this->totalPages);
		}
		$this->putBlockPosition($this->x, $this->y, $this->z);
		if($this->getProtocol() < ProtocolInfo::PROTOCOL_662){
            $this->putBool($this->dropBook);
		}
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleLecternUpdate($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
