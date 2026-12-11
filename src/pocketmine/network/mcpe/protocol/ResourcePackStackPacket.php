<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;
use pocketmine\network\mcpe\protocol\types\Experiments;
use pocketmine\resourcepacks\ResourcePack;
use function count;

class ResourcePackStackPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::RESOURCE_PACK_STACK_PACKET;

	public $mustAccept = false;

	public $behaviorPackStack = [];
	public $resourcePackStack = [];

	public $isExperimental = false;
	public $baseGameVersion = ProtocolInfo::MINECRAFT_VERSION_NETWORK;
	public $experiments;
	public $useVanillaEditorPacks = false;

	protected function decodePayload(){
		$this->mustAccept = $this->getBool();
		if($this->getProtocol() < ProtocolInfo::PROTOCOL_898){
			if($this->getProtocol() >= ProtocolInfo::PROTOCOL_110){
				$behaviorPackCount = $this->getUnsignedVarInt();
			}else{
				$behaviorPackCount = $this->getLShort();
			}
			while($behaviorPackCount-- > 0){
				$this->getString();
				$this->getString();
				if($this->getProtocol() >= ProtocolInfo::PROTOCOL_130){
					$this->getString();
				}
			}
		}

		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_110){
		    $resourcePackCount = $this->getUnsignedVarInt();
		}else{
			$resourcePackCount = $this->getLShort();
		}
		while($resourcePackCount-- > 0){
			$this->getString();
			$this->getString();
			if($this->getProtocol() >= ProtocolInfo::PROTOCOL_130){
		    	$this->getString();
			}
		}

		if ($this->getProtocol() >= ProtocolInfo::PROTOCOL_290) {
		    if($this->getProtocol() < ProtocolInfo::PROTOCOL_419){
	        	$this->isExperimental = $this->getBool();
		    }
	    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_385){
	        	$this->baseGameVersion = $this->getString();
	        	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_419){
	        	    $this->experiments = Experiments::read($this);
					if($this->getProtocol() >= ProtocolInfo::PROTOCOL_671){
				    	$this->useVanillaEditorPacks = $this->getBool();
					}
	        	}
	    	}
		}
	}

	protected function encodePayload(){
        $this->putBool($this->mustAccept);

		if($this->getProtocol() < ProtocolInfo::PROTOCOL_898){
			if($this->getProtocol() >= ProtocolInfo::PROTOCOL_110){
				$this->putUnsignedVarInt(count($this->behaviorPackStack));
			}else{
				$this->putLShort(count($this->behaviorPackStack));
			}
			foreach($this->behaviorPackStack as $entry){
				$this->putString($entry->getPackId());
				$this->putString($entry->getPackVersion());
				if($this->getProtocol() >= ProtocolInfo::PROTOCOL_130){
					$this->putString(""); 
				}
			}
		}

		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_110){
			$this->putUnsignedVarInt(count($this->resourcePackStack));
		}else{
		    $this->putLShort(count($this->resourcePackStack));
		}
		foreach($this->resourcePackStack as $entry){
			$this->putString($entry->getPackId());
			$this->putString($entry->getPackVersion());
			if($this->getProtocol() >= ProtocolInfo::PROTOCOL_130){
		    	$this->putString(""); 
			}
		}

		if ($this->getProtocol() >= ProtocolInfo::PROTOCOL_290) {
		    if($this->getProtocol() < ProtocolInfo::PROTOCOL_419){
                $this->putBool($this->isExperimental);
		    }
	    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_385){
	        	$this->putString($this->baseGameVersion);
	        	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_419){
	        	    $this->experiments->write($this);
					if($this->getProtocol() >= ProtocolInfo::PROTOCOL_671){
                        $this->putBool($this->useVanillaEditorPacks);
					}
	        	}
	    	}
		}
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleResourcePackStack($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
