<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;

class InteractPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::INTERACT_PACKET;

	public const ACTION_RIGHT_CLICK = 1;
	public const ACTION_LEFT_CLICK = 2;
	public const ACTION_LEAVE_VEHICLE = 3;
	public const ACTION_MOUSEOVER = 4;

	public const ACTION_OPEN_INVENTORY = 6;

	public $action;
	public $target;

	public $x = null;
	public $y = null;
	public $z = null;

	protected function decodePayload(){
		$this->action = $this->getByte();
		$this->target = $this->getEntityRuntimeId();

		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_2225){
			if($this->getBool()){
				$this->x = $this->getLFloat();
				$this->y = $this->getLFloat();
				$this->z = $this->getLFloat();
			}
		}elseif($this->getProtocol() >= ProtocolInfo::PROTOCOL_130){
			if($this->action === self::ACTION_MOUSEOVER || ($this->getProtocol() >= ProtocolInfo::PROTOCOL_486 && $this->action === self::ACTION_LEAVE_VEHICLE)){
				$this->x = $this->getLFloat();
				$this->y = $this->getLFloat();
				$this->z = $this->getLFloat();
			}
		}
	}

	protected function encodePayload(){
		$this->putByte($this->action);
		$this->putEntityRuntimeId($this->target);

		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_2225){
			if($this->x !== null && $this->y !== null && $this->z !== null){
				$this->putBool(true);
				$this->putLFloat((float) $this->x);
				$this->putLFloat((float) $this->y);
				$this->putLFloat((float) $this->z);
			}else{
				$this->putBool(false);
			}
		}elseif($this->getProtocol() >= ProtocolInfo::PROTOCOL_130){
			if($this->action === self::ACTION_MOUSEOVER || ($this->getProtocol() >= ProtocolInfo::PROTOCOL_486 && $this->action === self::ACTION_LEAVE_VEHICLE)){
				$this->putLFloat((float) ($this->x ?? 0.0));
				$this->putLFloat((float) ($this->y ?? 0.0));
				$this->putLFloat((float) ($this->z ?? 0.0));
			}
		}
	}

	public function mustBeDecoded() : bool{
		return true;
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleInteract($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
