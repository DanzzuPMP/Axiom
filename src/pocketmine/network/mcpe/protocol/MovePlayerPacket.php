<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\math\Vector3;
use pocketmine\network\mcpe\NetworkSession;

class MovePlayerPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::MOVE_PLAYER_PACKET;

	public const MODE_NORMAL = 0;
	public const MODE_RESET = 1;
	public const MODE_TELEPORT = 2;
	public const MODE_PITCH = 3; 

	public $entityRuntimeId;
	public $position;
	public $pitch;
	public $yaw;
	public $headYaw;
	public $mode = self::MODE_NORMAL;
	public $onGround = false; 
	public $ridingEid = 0;
	public $teleportCause = 0;
	public $teleportItem = 0;
	public $tick = 0;

	protected function decodePayload(){
		$this->entityRuntimeId = $this->getEntityRuntimeId();
		$this->position = $this->getVector3();
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
	    	$this->pitch = $this->getLFloat();
	    	$this->yaw = $this->getLFloat();
	    	$this->headYaw = $this->getLFloat();
		}else{
	    	$this->yaw = $this->getFloat();
	    	$this->headYaw = $this->getFloat();
	    	$this->pitch = $this->getFloat();
		}
		$this->mode = $this->getByte();
		$this->onGround = $this->getBool();
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_110){
	    	$this->ridingEid = $this->getEntityRuntimeId();
			if($this->getProtocol() >= ProtocolInfo::PROTOCOL_2225){
				if($this->getBool()){
					$this->teleportCause = $this->getLInt();
					$this->teleportItem = $this->getLInt();
				}
			}elseif($this->mode === MovePlayerPacket::MODE_TELEPORT){
		    	$this->teleportCause = $this->getLInt();
		    	$this->teleportItem = $this->getLInt();
	    	}
		    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_419){
		        $this->tick = $this->getUnsignedVarLong();
			}
		}
	}

	protected function encodePayload(){
		$this->putEntityRuntimeId($this->entityRuntimeId);
		$this->putVector3($this->position);
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
            $this->putLFloat($this->pitch);
            $this->putLFloat($this->yaw);
            $this->putLFloat($this->headYaw);
		}else{
            $this->putFloat($this->yaw);
            $this->putFloat($this->headYaw);
            $this->putFloat($this->pitch);
		}
        $this->putByte($this->mode);
        $this->putBool($this->onGround);
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_110){
	    	$this->putEntityRuntimeId($this->ridingEid);
			if($this->getProtocol() >= ProtocolInfo::PROTOCOL_2225){
				if($this->mode === MovePlayerPacket::MODE_TELEPORT){
					$this->putBool(true);
					$this->putLInt($this->teleportCause);
					$this->putLInt($this->teleportItem);
				}else{
					$this->putBool(false);
				}
			}elseif($this->mode === MovePlayerPacket::MODE_TELEPORT){
                $this->putLInt($this->teleportCause);
                $this->putLInt($this->teleportItem);
	    	}
		    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_419){
		        $this->putUnsignedVarLong($this->tick);
			}
		}
	}

	public function mustBeDecoded() : bool{
		return true;
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleMovePlayer($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
