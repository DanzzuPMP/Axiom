<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\entity\Skin;
use pocketmine\network\mcpe\NetworkSession;
use pocketmine\utils\UUID;

class PlayerSkinPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::PLAYER_SKIN_PACKET;

	public $uuid;
	public $oldSkinName = "";
	public $newSkinName = "";
	public $skin;
	public $premiumSkin = false;

	protected function decodePayload(){
		$this->uuid = $this->getUUID();

        if($this->getProtocol() < ProtocolInfo::PROTOCOL_370){
	    	$skinId = $this->getString();
	    	$this->newSkinName = $this->getString();
	    	$this->oldSkinName = $this->getString();
	    	if ($this->getProtocol() !== ProtocolInfo::PROTOCOL_201 && $this->getProtocol() >= ProtocolInfo::PROTOCOL_200 && $this->getProtocol() < ProtocolInfo::PROTOCOL_220) {
		    	$this->getLInt(); 
		    	$this->getLInt();
	     	}
	    	$skinData = $this->getString();
	    	if ($this->getProtocol() !== ProtocolInfo::PROTOCOL_201 && $this->getProtocol() >= ProtocolInfo::PROTOCOL_200 && $this->getProtocol() < ProtocolInfo::PROTOCOL_220) {
		    	$this->getLInt();
		    	$this->getLInt();
	    	}
	    	$capeData = "";
	    	if ($this->getProtocol() >= ProtocolInfo::PROTOCOL_131) {
	        	$capeData = $this->getString();
	    	}
	    	$geometryModel = $this->getString();
	    	$geometryData = $this->getString();

	    	$this->skin = new Skin($skinId, $skinData, $capeData, $geometryModel, $geometryData);

            if ($this->getProtocol() >= ProtocolInfo::PROTOCOL_260 && !$this->feof()) {
	        	$this->premiumSkin = $this->getBool();
            }
        }else{
            $this->skin = $this->getSkin();
	    	$this->newSkinName = $this->getString();
	    	$this->oldSkinName = $this->getString();
	    	if($this->getProtocol() === ProtocolInfo::PROTOCOL_390 || ($this->getProtocol() >= ProtocolInfo::PROTOCOL_401 && $this->getProtocol() !== ProtocolInfo::PROTOCOL_402)){
				if($this->getProtocol() < ProtocolInfo::PROTOCOL_2193){
					$this->getBool(); 
				}
	    	}
        }
	}

	protected function encodePayload(){
		$this->putUUID($this->uuid);

        if($this->getProtocol() < ProtocolInfo::PROTOCOL_370){
    		$this->putString($this->skin->getSkinId());
	    	$this->putString($this->newSkinName);
	    	$this->putString($this->oldSkinName);
			$skinData = $this->skin->getClientFriendlySkinData($this->getProtocol());
	    	if ($this->getProtocol() !== ProtocolInfo::PROTOCOL_201 && $this->getProtocol() >= ProtocolInfo::PROTOCOL_200 && $this->getProtocol() < ProtocolInfo::PROTOCOL_220) {
		    	$this->putLInt(1); 
		    	$this->putLInt(strlen($skinData));
	    	}
	    	$this->putString($skinData);
	    	if ($this->getProtocol() >= ProtocolInfo::PROTOCOL_131) {
		        if ($this->getProtocol() !== ProtocolInfo::PROTOCOL_201 && $this->getProtocol() >= ProtocolInfo::PROTOCOL_200 && $this->getProtocol() < ProtocolInfo::PROTOCOL_220) {
		        	$this->putLInt($this->skin->getCapeData() === "" ? 0 : 1);
		        	$this->putLInt(strlen($this->skin->getCapeData()));
	        	}
	        	$this->putString($this->skin->getCapeData());
	    	}
	    	$this->putString($this->skin->getGeometryName());
	    	$this->putString($this->skin->getGeometryData());

            if ($this->getProtocol() >= ProtocolInfo::PROTOCOL_260) {
                $this->putBool($this->premiumSkin);
            }
        }else{
            $this->putSkin($this->skin);
	    	$this->putString($this->newSkinName);
	    	$this->putString($this->oldSkinName);
	    	if($this->getProtocol() === ProtocolInfo::PROTOCOL_390 || ($this->getProtocol() >= ProtocolInfo::PROTOCOL_401 && $this->getProtocol() !== ProtocolInfo::PROTOCOL_402)){
				if($this->getProtocol() < ProtocolInfo::PROTOCOL_2193){
					$this->putBool($this->skin->getSerializedSkin()->isTrustedSkin());
				}
	    	}
        }
	}

	public function mustBeDecoded() : bool{
		return true;
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handlePlayerSkin($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
