<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;
use pocketmine\network\mcpe\protocol\types\WindowTypes;
use function chr;
use function ord;

class ContainerOpenPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::CONTAINER_OPEN_PACKET;

	public $windowId;
	public $type;
	public $slots = null;
	public $x;
	public $y;
	public $z;
	public $entityUniqueId = -1;

    private const HARDCODED_WINDOW_SLOTS = [
		WindowTypes::CONTAINER => 27,
		WindowTypes::INVENTORY => 36,
	    WindowTypes::WORKBENCH => 9,
		WindowTypes::FURNACE => 3,
		WindowTypes::ENCHANTMENT => 2,
		WindowTypes::BREWING_STAND => 5,
		WindowTypes::ANVIL => 2,
		WindowTypes::DISPENSER => 9,
		WindowTypes::DROPPER => 9,
		WindowTypes::HOPPER => 5,
		WindowTypes::CAULDRON => 1,
		WindowTypes::MINECART_CHEST => 9,
		WindowTypes::MINECART_HOPPER => 5,
		WindowTypes::HORSE => 2,
		WindowTypes::BEACON => 1,
		WindowTypes::STRUCTURE_EDITOR => 0,
		WindowTypes::TRADING => 3
	];

	protected function decodePayload(){
		$this->windowId = $this->getByte();
		$this->type = $this->getByte();
		if($this->getProtocol() < ProtocolInfo::PROTOCOL_110){
			$this->slots = $this->getProtocol() >= ProtocolInfo::PROTOCOL_90 ? $this->getVarInt() : $this->getShort();
		}
		$this->getBlockPosition($this->x, $this->y, $this->z);
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
	    	$this->entityUniqueId = $this->getEntityUniqueId();
		}
	}

	protected function encodePayload(){
        $this->putByte($this->windowId);
        $this->putByte($this->type);
		if($this->getProtocol() < ProtocolInfo::PROTOCOL_110){
		    $slots = $this->slots ?? (self::HARDCODED_WINDOW_SLOTS[$this->type] ?? 0);
		    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
		    	$this->putVarInt($slots);
		    }else{
		        $this->putShort($slots);
		    }
		}
		$this->putBlockPosition($this->x, $this->y, $this->z);
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
	        $this->putEntityUniqueId($this->entityUniqueId);
		}
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleContainerOpen($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
