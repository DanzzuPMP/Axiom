<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;
use pocketmine\network\mcpe\protocol\types\ShowStoreOfferRedirectType;

class ShowStoreOfferPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::SHOW_STORE_OFFER_PACKET;

	public $offerId;
	public $showAll;
	public $redirectType;

	protected function decodePayload(){
		$this->offerId = $this->getString();
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_630){
	    	$this->redirectType = ShowStoreOfferRedirectType::fromPacket($this->getByte());
		}else{
	    	$this->showAll = $this->getBool();
		}
	}

	protected function encodePayload(){
		$this->putString($this->offerId);
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_630){
	    	$this->putByte($this->redirectType->value);
		}else{
            $this->putBool($this->showAll);
		}
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleShowStoreOffer($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
