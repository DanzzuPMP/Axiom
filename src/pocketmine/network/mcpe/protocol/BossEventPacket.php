<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;

class BossEventPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::BOSS_EVENT_PACKET;

	
	public const TYPE_SHOW = 0;
	
	public const TYPE_REGISTER_PLAYER = 1;
	
	public const TYPE_HIDE = 2;
	
	public const TYPE_UNREGISTER_PLAYER = 3;
	
	public const TYPE_HEALTH_PERCENT = 4;
	
	public const TYPE_TITLE = 5;
	
	public const TYPE_UNKNOWN_6 = 6;
	
	public const TYPE_TEXTURE = 7;
	
	public const TYPE_QUERY = 8;

	public $bossEid;
	public $eventType;

	public $playerEid;
	public $healthPercent;
	public $title;
	public $filteredTitle = "";
	public $unknownShort;
	public $color;
	public $overlay;

	protected function decodePayload(){
		$this->bossEid = $this->getEntityUniqueId();
		$this->eventType = $this->getUnsignedVarInt();
		switch($this->eventType){
			case self::TYPE_REGISTER_PLAYER:
			case self::TYPE_UNREGISTER_PLAYER:
			case self::TYPE_QUERY:
				$this->playerEid = $this->getEntityUniqueId();
				break;
			case self::TYPE_SHOW:
				$this->title = $this->getString();
				if($this->getProtocol() >= ProtocolInfo::PROTOCOL_776){
					$this->filteredTitle = $this->getString();
				}
				$this->healthPercent = $this->getLFloat();
			case self::TYPE_UNKNOWN_6:
				$this->unknownShort = $this->getLShort();
			case self::TYPE_TEXTURE:
				$this->color = $this->getUnsignedVarInt();
				$this->overlay = $this->getUnsignedVarInt();
				break;
			case self::TYPE_HEALTH_PERCENT:
				$this->healthPercent = $this->getLFloat();
				break;
			case self::TYPE_TITLE:
				$this->title = $this->getString();
				if($this->getProtocol() >= ProtocolInfo::PROTOCOL_776){
					$this->filteredTitle = $this->getString();
				}
				break;
			default:
				break;
		}
	}

	protected function encodePayload(){
		$this->putEntityUniqueId($this->bossEid);
		$this->putUnsignedVarInt($this->eventType);
		switch($this->eventType){
			case self::TYPE_REGISTER_PLAYER:
			case self::TYPE_UNREGISTER_PLAYER:
			case self::TYPE_QUERY:
				$this->putEntityUniqueId($this->playerEid);
				break;
			case self::TYPE_SHOW:
				$this->putString($this->title);
				if($this->getProtocol() >= ProtocolInfo::PROTOCOL_776){
					$this->putString($this->filteredTitle);
				}
                $this->putLFloat($this->healthPercent);
			case self::TYPE_UNKNOWN_6:
                $this->putLShort($this->unknownShort);
			case self::TYPE_TEXTURE:
				$this->putUnsignedVarInt($this->color);
				$this->putUnsignedVarInt($this->overlay);
				break;
			case self::TYPE_HEALTH_PERCENT:
                $this->putLFloat($this->healthPercent);
				break;
			case self::TYPE_TITLE:
				$this->putString($this->title);
				if($this->getProtocol() >= ProtocolInfo::PROTOCOL_776){
					$this->putString($this->filteredTitle);
				}
				break;
			default:
				break;
		}
	}

	public function mustBeDecoded() : bool{
		return true;
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleBossEvent($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
