<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\multiversion\block\BlockPalette;
use pocketmine\network\mcpe\NetworkSession;

class UpdateBlockPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::UPDATE_BLOCK_PACKET;

	public const FLAG_NONE      = 0b0000;
	public const FLAG_NEIGHBORS = 0b0001;
	public const FLAG_NETWORK   = 0b0010;
	public const FLAG_NOGRAPHIC = 0b0100;
	public const FLAG_PRIORITY  = 0b1000;

	public const FLAG_ALL = self::FLAG_NEIGHBORS | self::FLAG_NETWORK;
	public const FLAG_ALL_PRIORITY = self::FLAG_ALL | self::FLAG_PRIORITY;

	public const DATA_LAYER_NORMAL = 0;
	public const DATA_LAYER_LIQUID = 1;

	public $x;
	public $z;
	public $y;
	public $blockId;
	public $blockMeta;
	public $flags;
	public $dataLayerId = self::DATA_LAYER_NORMAL;

	protected function decodePayload(){
	    if($this->getProtocol() < ProtocolInfo::PROTOCOL_90){
	        $this->x = $this->getInt();
	        $this->z = $this->getInt();
	        $this->y = $this->getByte();
	    }else{
		    $this->getBlockPosition($this->x, $this->y, $this->z);
	    }
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_220){
	    	$runtimeId = $this->getUnsignedVarInt();
	    	$palette = BlockPalette::getPalette($this->getProtocol());
	    	$blockData = $palette::fromStaticRuntimeId($runtimeId);
		    $this->blockId = $blockData[0];
		    $this->blockMeta = $blockData[1];
	    	$this->flags = $this->getUnsignedVarInt();
	    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_240){
	        	$this->dataLayerId = $this->getUnsignedVarInt();
	    	}
		}else{
		    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
	        	$this->blockId = $this->getUnsignedVarInt();
	        	$aux = $this->getUnsignedVarInt();
	        	$this->blockMeta = $aux & 0x0f;
	        	$this->flags = $aux >> 4;
		    }else{
		        $this->blockId = $this->getByte();
		        $aux = $this->getByte();
	        	$this->blockMeta = $aux & 0x0f;
	        	$this->flags = $aux >> 4;
		    }
		}
	}

	protected function encodePayload(){
	    if($this->getProtocol() < ProtocolInfo::PROTOCOL_90){
	        $this->putInt($this->x);
	        $this->putInt($this->z);
	        $this->putByte($this->y);
	    }else{
	    	$this->putBlockPosition($this->x, $this->y, $this->z);
	    }
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_220){
		    $palette = BlockPalette::getPalette($this->getProtocol());
	    	$runtimeId = $palette::toStaticRuntimeId($this->blockId, $this->blockMeta);
	    	$this->putUnsignedVarInt($runtimeId);
	    	$this->putUnsignedVarInt($this->flags);
	    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_240){
	        	$this->putUnsignedVarInt($this->dataLayerId);
	    	}
		}else{
		    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
	        	$this->putUnsignedVarInt($this->blockId);
	        	$this->putUnsignedVarInt(($this->flags << 4) | $this->blockMeta);
		    }else{
		        $this->putByte($this->blockId);
		        $this->putByte(($this->flags << 4) | $this->blockMeta);
		    }
		}
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleUpdateBlock($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
