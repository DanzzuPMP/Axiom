<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;

class AnimatePacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::ANIMATE_PACKET;

	public const ACTION_SWING_ARM = 1;

	public const ACTION_STOP_SLEEP = 3;
	public const ACTION_CRITICAL_HIT = 4;
	public const ACTION_MAGICAL_CRITICAL_HIT = 5;
	public const ACTION_ROW_RIGHT = 128;
	public const ACTION_ROW_LEFT = 129;

	private const MODERN_VALID_ACTIONS = [
		self::ACTION_SWING_ARM => true,
		self::ACTION_STOP_SLEEP => true,
		self::ACTION_CRITICAL_HIT => true,
		self::ACTION_MAGICAL_CRITICAL_HIT => true,
	];

	public $action;
	public $entityRuntimeId;
	public $data = 0.0;
	public $rowingTime = 0.0; 
	public $swingSource = null;

	protected function decodePayload(){
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_2225){
			$this->action = $this->getByte();
			$this->entityRuntimeId = $this->getEntityRuntimeId();
			$this->rowingTime = $this->getLFloat();
			if($this->getBool()){
				$this->getString(); 
			}
			$this->getByte(); 
		}elseif($this->getProtocol() >= ProtocolInfo::PROTOCOL_898){
			$this->action = $this->getByte();
			$this->entityRuntimeId = $this->getEntityRuntimeId();
			$this->data = $this->getLFloat();
			$this->rowingTime = $this->data;
			$this->swingSource = $this->getBool() ? $this->getString() : null;
		}elseif($this->getProtocol() >= ProtocolInfo::PROTOCOL_859){
			$this->action = $this->getVarInt();
			$this->entityRuntimeId = $this->getEntityRuntimeId();
			$this->data = $this->getLFloat();
			if($this->action === self::ACTION_ROW_LEFT || $this->action === self::ACTION_ROW_RIGHT){
				$this->rowingTime = $this->getLFloat();
			}
		}else{
			$this->action = $this->getProtocol() >= ProtocolInfo::PROTOCOL_90 ? $this->getVarInt() : $this->getByte();
			$this->entityRuntimeId = $this->getEntityRuntimeId();
			if($this->action & 0x80){
				$this->rowingTime = $this->getLFloat();
			}
		}
	}

	protected function encodePayload(){
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_2225){
			// Bedrock 1.26.60 rejects enum values outside {1, 3, 4, 5} with PacketViolationWarningPacket (invalid enum value)
			$action = isset(self::MODERN_VALID_ACTIONS[$this->action]) ? $this->action : self::ACTION_SWING_ARM;
			$this->putByte($action);
			$this->putEntityRuntimeId($this->entityRuntimeId);
			$this->putLFloat($this->rowingTime);
			$this->putBool(false);
			$this->putByte(0);
		}elseif($this->getProtocol() >= ProtocolInfo::PROTOCOL_898){
			$action = isset(self::MODERN_VALID_ACTIONS[$this->action]) ? $this->action : self::ACTION_SWING_ARM;
			$this->putByte($action);
			$this->putEntityRuntimeId($this->entityRuntimeId);
			$this->putLFloat($this->data ?? $this->rowingTime ?? 0.0);
			if($this->swingSource !== null){
				$this->putBool(true);
				$this->putString($this->swingSource);
			}else{
				$this->putBool(false);
			}
		}elseif($this->getProtocol() >= ProtocolInfo::PROTOCOL_859){
			$this->putVarInt($this->action);
			$this->putEntityRuntimeId($this->entityRuntimeId);
			$this->putLFloat($this->data ?? 0.0);
			if($this->action === self::ACTION_ROW_LEFT || $this->action === self::ACTION_ROW_RIGHT){
				$this->putLFloat($this->rowingTime);
			}
		}else{
			$action = ($this->getProtocol() >= ProtocolInfo::PROTOCOL_419 && !isset(self::MODERN_VALID_ACTIONS[$this->action]))
				? self::ACTION_SWING_ARM
				: $this->action;
			if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
				$this->putVarInt($action);
			}else{
				$this->putByte($action);
			}
			$this->putEntityRuntimeId($this->entityRuntimeId);
			if($action & 0x80){
				$this->putLFloat($this->rowingTime);
			}
		}
	}

	public function mustBeDecoded() : bool{
		return true;
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleAnimate($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
