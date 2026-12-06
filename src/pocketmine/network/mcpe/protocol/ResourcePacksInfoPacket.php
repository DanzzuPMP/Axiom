<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;
use pocketmine\resourcepacks\ResourcePack;
use pocketmine\utils\UUID;
use function count;

class ResourcePacksInfoPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::RESOURCE_PACKS_INFO_PACKET;

	public $mustAccept = false; 
	public $hasAddons = false;
	public $hasScripts = false; 
	public $forceDisableVibrantVisuals = false;
	public $worldTemplateId;
	public $worldTemplateVersion;
	public $forceServerPacks = false;
	public $behaviorPackEntries = [];
	public $resourcePackEntries = [];
	public $cdnUrls = [];

	protected function decodePayload(){
		$this->mustAccept = $this->getBool();
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_331){
			if($this->getProtocol() >= ProtocolInfo::PROTOCOL_662){
				$this->hasAddons = $this->getBool();
			}
	    	$this->hasScripts = $this->getBool();
	    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_818){
	    		$this->forceDisableVibrantVisuals = $this->getBool();
	    	}
	    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_448 && $this->getProtocol() < ProtocolInfo::PROTOCOL_729){
	    	    $this->forceServerPacks = $this->getBool();
	    	}elseif($this->getProtocol() >= ProtocolInfo::PROTOCOL_766){
				$this->worldTemplateId = $this->getUUID();
				$this->worldTemplateVersion = $this->getString();
			}
		}
		if($this->getProtocol() < ProtocolInfo::PROTOCOL_729){
	    	$behaviorPackCount = $this->getLShort();
	    	while($behaviorPackCount-- > 0){
		    	$this->getString();
		    	$this->getString();
		    	$this->getLLong();
		    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_110){
		        	$this->getString();
		        	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_130){
		            	$this->getString();
		            	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_280){
		                	$this->getString();
		        	        if($this->getProtocol() >= ProtocolInfo::PROTOCOL_331){
		                    	$this->getBool();
                                if($this->getProtocol() >= ProtocolInfo::PROTOCOL_712){
                                    $this->getBool();
                                }
							}
                        }
		        	}
		    	}
			}
		}

		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_2225){
			$resourcePackCount = $this->getUnsignedVarInt();
		}else{
			$resourcePackCount = $this->getLShort();
		}
		while($resourcePackCount-- > 0){
			if($this->getProtocol() >= ProtocolInfo::PROTOCOL_766){
				$this->getUUID();
			}else{
				$this->getString();
			}
			$this->getString();
            $this->getLLong();
            if($this->getProtocol() >= ProtocolInfo::PROTOCOL_110){
		    	$this->getString();
		    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_130){
		        	$this->getString();
		        	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_280){
		    	        $this->getString();
		            	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_331){
		                	$this->getBool();
                            if($this->getProtocol() >= ProtocolInfo::PROTOCOL_712){
                                $this->getBool();
                            }
		                	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_422){
		            	        $this->getBool();
						    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_748){
							    	$this->getString();
						    	}
							}
		            	}
		        	}
		    	}
			}
		}

		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_618 && $this->getProtocol() < ProtocolInfo::PROTOCOL_748){
	    	$this->cdnUrls = [];
	    	for($i = 0, $count = $this->getUnsignedVarInt(); $i < $count; $i++){
		    	$packId = $this->getString();
		    	$cdnUrl = $this->getString();
		    	$this->cdnUrls[$packId] = $cdnUrl;
			}
		}
	}

	protected function encodePayload(){
        $this->putBool($this->mustAccept);
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_331){
			if($this->getProtocol() >= ProtocolInfo::PROTOCOL_662){
                $this->putBool($this->hasAddons);
			}
            $this->putBool($this->hasScripts);
            if($this->getProtocol() >= ProtocolInfo::PROTOCOL_818){
            	$this->putBool($this->forceDisableVibrantVisuals);
            }
	    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_448 && $this->getProtocol() < ProtocolInfo::PROTOCOL_729){
	    	    $this->putBool($this->forceServerPacks);
	    	}elseif($this->getProtocol() >= ProtocolInfo::PROTOCOL_766){
				$this->putUUID($this->worldTemplateId);
				$this->putString($this->worldTemplateVersion);
			}
		}

		if($this->getProtocol() < ProtocolInfo::PROTOCOL_729){
            $this->putLShort(count($this->behaviorPackEntries));
		    foreach($this->behaviorPackEntries as $entry){
		    	$this->putString($entry->getPackId());
		    	$this->putString($entry->getPackVersion());
                $this->putLLong($entry->getPackSize());
                if($this->getProtocol() >= ProtocolInfo::PROTOCOL_110){
		        	$this->putString(""); 
			        if($this->getProtocol() >= ProtocolInfo::PROTOCOL_130){
		            	$this->putString(""); 
		            	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_280){
		                	$this->putString($entry->getPackId()); 
		                	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_331){
                                $this->putBool(false); 
                                if($this->getProtocol() >= ProtocolInfo::PROTOCOL_712){
                                    $this->putBool(false); 
                                }
							}
                        }
		        	}
		    	}
			}
		}
        if($this->getProtocol() >= ProtocolInfo::PROTOCOL_2225){
            $this->putUnsignedVarInt(count($this->resourcePackEntries));
        }else{
            $this->putLShort(count($this->resourcePackEntries));
        }
		foreach($this->resourcePackEntries as $entry){
			if($this->getProtocol() >= ProtocolInfo::PROTOCOL_766){
				$this->putUUID(UUID::fromString($entry->getPackId()));
			}else{
			    $this->putString($entry->getPackId());
			}
			$this->putString($entry->getPackVersion());
            $this->putLLong($entry->getPackSize());
            if($this->getProtocol() >= ProtocolInfo::PROTOCOL_110){
		    	$this->putString($entry->getEncryptionKey() ?? ""); 
		    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_130){
		        	$this->putString(""); 
		        	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_280){
		            	$this->putString($entry->getPackId()); 
		            	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_331){
                            $this->putBool(false); 
                            if($this->getProtocol() >= ProtocolInfo::PROTOCOL_712){
                                $this->putBool(false); 
                            }
		                	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_422){
		            	        $this->putBool(false); 
						    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_748){
							    	$cdnUrl = method_exists($entry, "getCdnUrl")
							    		? $entry->getCdnUrl()
							    		: ($this->cdnUrls[$entry->getPackId()] ?? "");
							    	$this->putString($cdnUrl);
						    	}
							}
		            	}
		        	}
		    	}
			}
		}

		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_618 && $this->getProtocol() < ProtocolInfo::PROTOCOL_748){
		    $this->putUnsignedVarInt(count($this->cdnUrls));
		    foreach($this->cdnUrls as $packId => $cdnUrl){
		    	$this->putString($packId);
		    	$this->putString($cdnUrl);
			}
		}
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleResourcePacksInfo($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
