<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\multiversion\MultiversionEnums;
use pocketmine\network\mcpe\NetworkSession;

class PlayerActionPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::PLAYER_ACTION_PACKET;

    public const ACTION_START_BREAK = 0;
    public const ACTION_ABORT_BREAK = 1;
    public const ACTION_STOP_BREAK = 2;
    public const ACTION_GET_UPDATED_BLOCK = 3;
    public const ACTION_DROP_ITEM = 4;
    public const ACTION_RELEASE_ITEM = 41;
    public const ACTION_START_SLEEPING = 5;
    public const ACTION_STOP_SLEEPING = 6;
    public const ACTION_RESPAWN = 7;
    public const ACTION_JUMP = 8;
    public const ACTION_START_SPRINT = 9;
    public const ACTION_STOP_SPRINT = 10;
    public const ACTION_START_SNEAK = 11;
    public const ACTION_STOP_SNEAK = 12;
    public const ACTION_CREATIVE_PLAYER_DESTROY_BLOCK = 13;
    public const ACTION_DIMENSION_CHANGE_REQUEST = 40; 
    public const ACTION_DIMENSION_CHANGE_ACK = 14; 
    public const ACTION_START_GLIDE = 15;
    public const ACTION_STOP_GLIDE = 16;
    public const ACTION_BUILD_DENIED = 17;
    public const ACTION_CONTINUE_BREAK = 18;
    public const ACTION_CHANGE_SKIN = 19;
    public const ACTION_SET_ENCHANTMENT_SEED = 20;
    public const ACTION_START_SWIMMING = 21;
    public const ACTION_STOP_SWIMMING = 22;
    public const ACTION_START_SPIN_ATTACK = 23; 
    public const ACTION_STOP_SPIN_ATTACK = 24;
    public const ACTION_INTERACT_BLOCK = 25;
    public const ACTION_PREDICT_DESTROY_BLOCK = 26;
    public const ACTION_CONTINUE_DESTROY_BLOCK = 27;
    public const ACTION_START_ITEM_USE_ON = 28;
    public const ACTION_STOP_ITEM_USE_ON = 29;
    public const ACTION_HANDLED_TELEPORT = 30;
	public const ACTION_MISSED_SWING = 31;
	public const ACTION_START_CRAWLING = 32;
	public const ACTION_STOP_CRAWLING = 33;
	public const ACTION_START_FLYING = 34;
	public const ACTION_STOP_FLYING = 35;
	public const ACTION_ACK_ACTOR_DATA = 36;
	public const ACTION_START_USING_ITEM = 37;

	public $entityRuntimeId;
	public $action;
	public $x;
	public $y;
	public $z;
	public $rx;
	public $ry;
	public $rz;
	public $face;

	protected function decodePayload(){
		$this->entityRuntimeId = $this->getEntityRuntimeId();
		$this->action = MultiversionEnums::getPlayerActionName($this->getProtocol(), $this->getProtocol() >= ProtocolInfo::PROTOCOL_90 ? $this->getVarInt() : $this->getInt());
		$this->getBlockPosition($this->x, $this->y, $this->z);
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_526){
		    $this->getBlockPosition($this->rx, $this->ry, $this->rz);
		}
		$this->face = $this->getProtocol() >= ProtocolInfo::PROTOCOL_90 ? $this->getVarInt() : $this->getInt();
	}

	protected function encodePayload(){
		$this->putEntityRuntimeId($this->entityRuntimeId);
		$action = MultiversionEnums::getPlayerActionId($this->getProtocol(), $this->action);
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
		    $this->putVarInt($action);
		}else{
		    $this->putInt($action);
		}
		$this->putBlockPosition($this->x, $this->y, $this->z);
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_526){
		    $this->putBlockPosition($this->rx, $this->ry, $this->rz);
		}
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
	    	$this->putVarInt($this->face);
		}else{
		    $this->putInt($this->face);
		}
	}

	public function mustBeDecoded() : bool{
		return true;
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handlePlayerAction($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
