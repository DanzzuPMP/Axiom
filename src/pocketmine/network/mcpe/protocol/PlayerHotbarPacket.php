<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;
use pocketmine\network\mcpe\protocol\types\ContainerIds;
use function chr;
use function ord;
use UnexpectedValueException;

class PlayerHotbarPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::PLAYER_HOTBAR_PACKET;

	public $selectedHotbarSlot;
	public $windowId = ContainerIds::INVENTORY;
	public $slots = [];
	public $selectHotbarSlot = true;

	protected function decodePayload(){
		$this->selectedHotbarSlot = $this->getUnsignedVarInt();
		$this->windowId = $this->getByte();
		if ($this->getProtocol() === ProtocolInfo::PROTOCOL_201 || $this->getProtocol() < ProtocolInfo::PROTOCOL_200) {
            $slots = $this->getUnsignedVarInt();
	    if($slots > 128){
	        throw new UnexpectedValueException("Too many slots count: $slots");
	    }
            for ($slot = 0; $slot < $slots; ++$slot) {
                $this->slots[$slot] = $this->getUnsignedVarInt();
            }
		}
		if ($this->getProtocol() >= ProtocolInfo::PROTOCOL_135) {
	    	$this->selectHotbarSlot = $this->getBool();
		}
	}

	protected function encodePayload(){
		$this->putUnsignedVarInt($this->selectedHotbarSlot);
        $this->putByte($this->windowId);
		if ($this->getProtocol() === ProtocolInfo::PROTOCOL_201 || $this->getProtocol() < ProtocolInfo::PROTOCOL_200) {
	    	$this->putUnsignedVarInt(count($this->slots));
	    	foreach ($this->slots as $slot) {
		    	$this->putUnsignedVarInt($slot);
	    	}
		}
		if ($this->getProtocol() >= ProtocolInfo::PROTOCOL_135) {
            $this->putBool($this->selectHotbarSlot);
		}
	}

	public function mustBeDecoded() : bool{
		return true;
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handlePlayerHotbar($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
