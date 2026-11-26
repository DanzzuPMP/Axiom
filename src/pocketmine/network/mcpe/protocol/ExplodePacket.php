<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\math\Vector3;
use pocketmine\network\mcpe\NetworkSession;
use function count;

class ExplodePacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::EXPLODE_PACKET;

	public $position;
	public $radius;
	public $records = [];

	public function clean(){
		$this->records = [];
		return parent::clean();
	}

	protected function decodePayload(){
		$this->position = $this->getVector3();
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_110){
	    	$this->radius = (float) ($this->getVarInt() / 32);
		}else{
			$this->radius = $this->getProtocol() >= ProtocolInfo::PROTOCOL_90 ? $this->getLFloat() : $this->getFloat();
		}
		$count = $this->getProtocol() >= ProtocolInfo::PROTOCOL_90 ? $this->getUnsignedVarInt() : $this->getInt();
		for($i = 0; $i < $count; ++$i){
			$x = $y = $z = 0;
			if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
		    	$this->getSignedBlockPosition($x, $y, $z);
			}else{
			    $x = $this->getByte();
			    $y = $this->getByte();
			    $z = $this->getByte();
			}
			$this->records[$i] = new Vector3($x, $y, $z);
		}
	}

	protected function encodePayload(){
		$this->putVector3($this->position);
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_110){
	    	$this->putVarInt((int) ($this->radius * 32));
		}else{
		    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
		    	$this->putLFloat($this->radius);
		    }else{
		        $this->putFloat($this->radius);
		    }
		}
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
	    	$this->putUnsignedVarInt(count($this->records));
		}else{
		    $this->putInt(count($this->records));
		}
		if(count($this->records) > 0){
			foreach($this->records as $record){
			    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
			    	$this->putSignedBlockPosition((int) $record->x, (int) $record->y, (int) $record->z);
			    }else{
			        $this->putByte((int) $record->x);
			    	$this->putByte((int) $record->y);
			    	$this->putByte((int) $record->z);
			    }
			}
		}
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleExplode($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
