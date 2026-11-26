<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;
use function pack;
use function unpack;

class GuiDataPickItemPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::GUI_DATA_PICK_ITEM_PACKET;

	public $itemDescription;
	public $itemEffects;
	public $hotbarSlot;

	protected function decodePayload(){
	    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_131){
	    	$this->itemDescription = $this->getString();
	    	$this->itemEffects = $this->getString();
	    }
		$this->hotbarSlot = $this->getLInt();
	}

	protected function encodePayload(){
	    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_131){
	    	$this->putString($this->itemDescription);
	    	$this->putString($this->itemEffects);
	    }
        $this->putLInt($this->hotbarSlot);
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleGuiDataPickItem($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
