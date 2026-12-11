<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\math\Vector3;
use pocketmine\network\mcpe\NetworkSession;
use function chr;
use function ord;
use function pack;
use function unpack;

class MoveActorAbsolutePacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::MOVE_ACTOR_ABSOLUTE_PACKET;

	public const FLAG_GROUND = 0x01;
	public const FLAG_TELEPORT = 0x02;

	public $entityRuntimeId;
	public $flags = 0;
	public $position;
	public $pitch;
	public $yaw;
	public $headYaw; 

	protected function decodePayload(){
		if($this->getProtocol() < ProtocolInfo::PROTOCOL_81){
			$this->getInt(); // count
			$this->entityRuntimeId = $this->getEntityRuntimeId();
			$this->position = $this->getVector3();
			$this->yaw = $this->getFloat();
			$this->headYaw = $this->getFloat();
			$this->pitch = $this->getFloat();
			$this->flags = 0;
			return;
		}
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_273){
	    	$this->entityRuntimeId = $this->getEntityRuntimeId();
	    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_274){
	        	$this->flags = $this->getByte();
	    	}else{
                $this->flags = $this->getLShort();
	    	}
	    	$this->position = $this->getVector3();
	    	$this->pitch = $this->getByteRotation();
	    	$this->yaw = $this->getByteRotation();
	    	$this->headYaw = $this->getByteRotation();
		}else{
	    	$this->entityRuntimeId = $this->getEntityRuntimeId();
	    	$this->position = $this->getVector3();
	    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
	        	$this->pitch = $this->getByteRotation();
	        	$this->headYaw = $this->getByteRotation();
	        	$this->yaw = $this->getByteRotation();
	    	}else{
	    	    $this->pitch = $this->getByteRotation();
	        	$this->yaw = $this->getByteRotation();
	        	$this->headYaw = $this->getByteRotation();
	    	}

	    	$this->flags = 0;
            if($this->getProtocol() >= ProtocolInfo::PROTOCOL_110){
                $onGround = $this->getBool();
                $isTeleported = $this->getBool();
                if($onGround){
                    $this->flags |= self::FLAG_GROUND;
                }
                if($isTeleported){
                    $this->flags |= self::FLAG_TELEPORT;
                }
            }
		}
	}

	protected function encodePayload(){
		if($this->getProtocol() < ProtocolInfo::PROTOCOL_81){
			$this->putInt(1);
			$this->putEntityRuntimeId($this->entityRuntimeId);
			$this->putVector3($this->position);
			$this->putFloat((float) $this->yaw);
			$this->putFloat((float) ($this->headYaw ?? $this->yaw));
			$this->putFloat((float) $this->pitch);
			return;
		}
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_273){
	    	$this->putEntityRuntimeId($this->entityRuntimeId);
	    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_274){
                $this->putByte($this->flags);
	    	}else{
                $this->putLShort($this->flags);
	    	}
	    	$this->putVector3($this->position);
	    	$this->putByteRotation($this->pitch);
	    	$this->putByteRotation($this->yaw);
	    	$this->putByteRotation($this->headYaw);
		}else{
	    	$this->putEntityRuntimeId($this->entityRuntimeId);
	    	$this->putVector3($this->position);
	    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
	        	$this->putByteRotation($this->pitch);
	        	$this->putByteRotation($this->headYaw);
	        	$this->putByteRotation($this->yaw);
	    	}else{
	    	    $this->putByteRotation($this->pitch);
	        	$this->putByteRotation($this->yaw);
	        	$this->putByteRotation($this->headYaw);
	    	}

            if($this->getProtocol() >= ProtocolInfo::PROTOCOL_110){
				$this->putBool(($this->flags & self::FLAG_GROUND) !== 0);
				$this->putBool(($this->flags & self::FLAG_TELEPORT) !== 0);
            }
		}
	}

	public function mustBeDecoded() : bool{
		return true;
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleMoveActorAbsolute($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
