<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\math\Vector3;
use pocketmine\nbt\NetworkLittleEndianNBTStream;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\ListTag;
use pocketmine\network\mcpe\multiversion\block\BlockPalette;
use pocketmine\network\mcpe\multiversion\inventory\ItemPalette;
use pocketmine\network\mcpe\NetworkBinaryStream;
use pocketmine\network\mcpe\NetworkSession;
use pocketmine\network\mcpe\protocol\types\BlockPaletteEntry;
use pocketmine\network\mcpe\protocol\types\ChatRestrictionLevel;
use pocketmine\network\mcpe\protocol\types\EditorWorldType;
use pocketmine\network\mcpe\protocol\types\EducationEditionOffer;
use pocketmine\network\mcpe\protocol\types\EducationUriResource;
use pocketmine\network\mcpe\protocol\types\Experiments;
use pocketmine\network\mcpe\protocol\types\GameRuleType;
use pocketmine\network\mcpe\protocol\types\GeneratorType;
use pocketmine\network\mcpe\protocol\types\MultiplayerGameVisibility;
use pocketmine\network\mcpe\protocol\types\NetworkPermissions;
use pocketmine\network\mcpe\protocol\types\PlayerMovementSettings;
use pocketmine\network\mcpe\protocol\types\PlayerPermissions;
use pocketmine\network\mcpe\protocol\types\SpawnSettings;
use pocketmine\utils\UUID;
use UnexpectedValueException;
use function count;
use function file_get_contents;
use function json_decode;
use function ord;
use function pack;
use const pocketmine\RESOURCE_PATH;

class StartGamePacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::START_GAME_PACKET;

	private static $itemTableCache = null;

	public $entityUniqueId;
	public $entityRuntimeId;
	public $playerGamemode;

	public $playerPosition;

	public $pitch;
	public $yaw;

	public $seed;
	public $spawnSettings;
	public $generator = GeneratorType::OVERWORLD;
	public $worldGamemode;
	public $hardcore = false;
	public $difficulty;
	public $spawnX;
	public $spawnY;
	public $spawnZ;
	public $hasAchievementsDisabled = true;
	public $isEditorMode = false;
	public $editorWorldType = EditorWorldType::NON_EDITOR;
	public $createdInEditorMode = false;
	public $exportedFromEditorMode = false;
	public $time = -1;
	public $dayCycleStopTime = false;
	public $eduEditionOffer = EducationEditionOffer::NONE;
	public $eduMode = false;
	public $hasEduFeaturesEnabled = false;
	public $eduProductUUID = "";
	public $rainLevel;
	public $lightningLevel;
	public $hasConfirmedPlatformLockedContent = false;
	public $isMultiplayerGame = true;
	public $hasLANBroadcast = true;
	public $hasXboxLiveBroadcast = false;
	public $xboxLiveBroadcastMode = MultiplayerGameVisibility::PUBLIC;
	public $platformBroadcastMode = MultiplayerGameVisibility::PUBLIC;
	public $commandsEnabled;
	public $isTexturePacksRequired = true;
	public $gameRules = [ 
		"naturalregeneration" => [GameRuleType::BOOL, false, false] 
	];
	public $experiments;
	public $hasBonusChestEnabled = false;
	public $hasStartWithMapEnabled = false;
	public $hasTrustPlayersEnabled = false;
	public $defaultPlayerPermission = PlayerPermissions::MEMBER; 

	public $serverChunkTickRadius = 4; 

	public $hasPlatformBroadcast = false;
	public $xboxLiveBroadcastIntent = false;
	public $hasLockedBehaviorPack = false;
	public $hasLockedResourcePack = false;
	public $isFromLockedWorldTemplate = false;
	public $useMsaGamertagsOnly = false;
	public $isFromWorldTemplate = false;
	public $isWorldTemplateOptionLocked = false;
	public $onlySpawnV1Villagers = false;
	public $disablePersona = false;
	public $disableCustomSkins = false;
	public $muteEmoteAnnouncements = false;
	public $vanillaVersion = ProtocolInfo::MINECRAFT_VERSION_NETWORK;
	public $limitedWorldWidth = 0;
	public $limitedWorldLength = 0;
	public $isNewNether = false;
	public $eduSharedUriResource = null;
	public $experimentalGameplayOverride = null;
	public $chatRestrictionLevel = ChatRestrictionLevel::NONE;
	public $disablePlayerInteractions = false;
	public $serverIdentifier = "";
	public $worldIdentifier = "";
	public $scenarioIdentifier = "";
	public $ownerIdentifier = "";

	public $levelId = ""; 
	public $worldName;
	public $premiumWorldTemplateId = "";
	public $isTrial = false;
	public $playerMovementSettings;
	public $isMovementServerAuthoritative = false;
	public $currentTick = 0; 
	public $enchantmentSeed = 0;
	public $multiplayerCorrelationId = ""; 
	public $enableNewInventorySystem = false; 
	public $serverSoftwareVersion;
	public $playerActorProperties;
	public $blockPaletteChecksum;
    public $worldTemplateId;
    public $enableClientSideChunkGeneration = false;
	public $blockNetworkIdsAreHashes = false; 
	public $enableTickDeathSystems = false;
	public $networkPermissions;
	public $editorLevelMigrationVersion = 0;
	public $serverEditorConnectionPolicy = 0;
	public $allowAnonymousBlockDropsInEditorWorlds = false;

	private static array $encodedBlockPaletteCache = [];

	public static function getEncodedBlockPalette(int $protocol = ProtocolInfo::PROTOCOL_2225) : string{
		$key = $protocol >= ProtocolInfo::PROTOCOL_2259 ? 2259 : 2225;
		if(!isset(self::$encodedBlockPaletteCache[$key])){
			$path = \pocketmine\RESOURCE_PATH . "vanilla/palette/{$key}/data_driven_blocks.nbt";
			if(file_exists($path)){
				$nbt = (new NetworkLittleEndianNBTStream())->read(file_get_contents($path));
				if($nbt instanceof CompoundTag){
					$list = $nbt->getListTag("blockPalette");
					if($list !== null){
						$stream = new NetworkBinaryStream();
						$stream->putUnsignedVarInt(count($list));
						$writer = new NetworkLittleEndianNBTStream();
						foreach($list as $entry){
							if($entry instanceof CompoundTag){
								$stream->putString($entry->getString("name"));
								$statesTag = clone $entry->getCompoundTag("states");
								$statesTag->setName("");
								$stream->put($writer->write($statesTag));
							}
						}
						self::$encodedBlockPaletteCache[$key] = $stream->getBuffer();
					}
				}
			}
			if(!isset(self::$encodedBlockPaletteCache[$key])){
				$stream = new NetworkBinaryStream();
				$stream->putUnsignedVarInt(0);
				self::$encodedBlockPaletteCache[$key] = $stream->getBuffer();
			}
		}
		return self::$encodedBlockPaletteCache[$key];
	}

	public static function getEncodedBlockPalette2225() : string{
		return self::getEncodedBlockPalette(ProtocolInfo::PROTOCOL_2225);
	}

	public $blockTable = null;
	public $blockPalette = [];
	public $itemTable = null;

	protected function decodePayload(){
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_2193){
			$this->decodePayload2225();
			return;
		}
	    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
	    	$this->entityUniqueId = $this->getEntityUniqueId();
	    	$this->entityRuntimeId = $this->getEntityRuntimeId();
	    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_110){
	        	$this->playerGamemode = $this->getVarInt();
	    	}

	    	$this->playerPosition = $this->getVector3();

	    	$this->pitch = $this->getLFloat();
	    	$this->yaw = $this->getLFloat();

	    	
	    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_503){
		        $this->seed = $this->getLLong();
	    	}else{
	        	$this->seed = $this->getVarInt();
	    	}
	    	if($this->getProtocol() === ProtocolInfo::PROTOCOL_400){
		        $this->get(1);
		        $this->get(1);
		        $this->getString();
	    	}
	    	$this->spawnSettings = SpawnSettings::read($this);
	    	$this->generator = $this->getVarInt();
	    	$this->worldGamemode = $this->getVarInt();
	    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_671){
                $this->hardcore = $this->getBool();
	    	}
	    	$this->difficulty = $this->getVarInt();
	    	$this->getBlockPosition($this->spawnX, $this->spawnY, $this->spawnZ);
            $this->hasAchievementsDisabled = $this->getBool();
	    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_534){
		    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_618){
			    	$this->editorWorldType = $this->getVarInt();
		    	}else{
                    $this->isEditorMode = $this->getBool();
		    	}
		    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_582){
                    $this->createdInEditorMode = $this->getBool();
                    $this->exportedFromEditorMode = $this->getBool();
		    	}
	    	}
	    	$this->time = $this->getVarInt();
	    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_370){
		        if($this->getProtocol() === ProtocolInfo::PROTOCOL_400){
		            $this->get(1);
		        }
		        $this->eduEditionOffer = $this->getVarInt();
	    	}else{
                $this->eduMode = $this->getBool();
	    	}
	    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_260 && $this->vanillaVersion != '1.2.20.1'){
                $this->hasEduFeaturesEnabled = $this->getBool();
	        	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_401){
	            	$this->eduProductUUID = $this->getString();
	        	}
	    	}
	    	$this->rainLevel = $this->getLFloat();
	    	$this->lightningLevel = $this->getLFloat();
	    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_332){
                $this->hasConfirmedPlatformLockedContent = $this->getBool();
	    	}
	    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_130){
                $this->isMultiplayerGame = $this->getBool();
                $this->hasLANBroadcast = $this->getBool();
	        	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_330){
	            	$this->xboxLiveBroadcastMode = $this->getVarInt();
	                $this->platformBroadcastMode = $this->getVarInt();
	            	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_392 && $this->getProtocol() < ProtocolInfo::PROTOCOL_400){
	        	        $this->get(1);
	            	}
	        	} else {
                    $this->hasXboxLiveBroadcast = $this->getBool();
	        	}
	    	}
	    	$this->commandsEnabled = $this->getBool();
	    	$this->isTexturePacksRequired = $this->getBool();
	    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_110){
		    	$this->gameRules = $this->getGameRules(true);
		    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_130){
         	       if($this->getProtocol() >= ProtocolInfo::PROTOCOL_419){
                	   $this->experiments = Experiments::read($this);
       		        }
	    	    	$this->hasBonusChestEnabled = $this->getBool();
	    	    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_132){
	        	    	$this->hasStartWithMapEnabled = $this->getBool();
	    	    	}
	    	    	if($this->getProtocol() < ProtocolInfo::PROTOCOL_330){
			            $this->hasTrustPlayersEnabled = $this->getBool();
	   		     	}
	    	    	$this->defaultPlayerPermission = $this->getVarInt();
	    	    	if($this->getProtocol() < ProtocolInfo::PROTOCOL_330){
		    	        $this->xboxLiveBroadcastMode = $this->getVarInt();
	    	    	}
	    	    	if($this->getProtocol() !== ProtocolInfo::PROTOCOL_201 && $this->getProtocol() >= ProtocolInfo::PROTOCOL_200){
	        	    	$this->serverChunkTickRadius = $this->getLInt();
	    	    	}
	    	    	if($this->getProtocol() < ProtocolInfo::PROTOCOL_330){
		    	        $this->hasPlatformBroadcast = $this->getBool();
		   		        $this->platformBroadcastMode = $this->getVarInt();
		    	        $this->xboxLiveBroadcastIntent = $this->getBool();
	    	    	}
                	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_260 && $this->vanillaVersion != '1.2.20.1'){
	        	    	$this->hasLockedBehaviorPack = $this->getBool();
	    	        	$this->hasLockedResourcePack = $this->getBool();
	        	    	$this->isFromLockedWorldTemplate = $this->getBool();
	        	    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_290){
	    	            	$this->useMsaGamertagsOnly = $this->getBool();
		           	    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_311){
	                	    	$this->isFromWorldTemplate = $this->getBool();
	                	    	$this->isWorldTemplateOptionLocked = $this->getBool();
	                	    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_361){
	                    	    	$this->onlySpawnV1Villagers = $this->getBool();
	                    	    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_544){
	                    	        	$this->disablePersona = $this->getBool();
	                    	        	$this->disableCustomSkins = $this->getBool();
	                    	        	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_567){
	                    	            	$this->muteEmoteAnnouncements = $this->getBool();
	                    	        	}
	                    	    	}
	                    	    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_370){
	                        	    	$this->vanillaVersion = $this->getString();
	                        	    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_392){
	                            	    	$this->limitedWorldWidth = $this->getLInt();
	                            	    	$this->limitedWorldLength = $this->getLInt();
	                            	    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_400){
	                                		    $this->isNewNether = $this->getBool();
	                                    		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_407){
	                                	    	    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_465){
	                                	        	    $this->eduSharedUriResource = EducationUriResource::read($this);
	                                	    	    }
	                                	    	    if($this->getBool()){
	                                	    	    	$this->experimentalGameplayOverride = $this->getBool();
	                                	    	    }else{
	                                	    	    	$this->experimentalGameplayOverride = null;
	                                	    	    }
	                                	    	    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_544){
	                                	           	$this->chatRestrictionLevel = ord($this->get(1));
	                                	           	$this->disablePlayerInteractions = $this->getBool();
												    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_685 && $this->getProtocol() < ProtocolInfo::PROTOCOL_924){
													    	$this->serverIdentifier = $this->getString();
													    	$this->worldIdentifier = $this->getString();
													    	$this->scenarioIdentifier = $this->getString();
													    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_818){
													    		$this->ownerIdentifier = $this->getString();
													    	}
												    	}
	                                	    	    }
	                                    		}
	                                		}
	                        	    	}else{
	                            	    	if($this->getProtocol() === ProtocolInfo::PROTOCOL_386 || $this->getProtocol() === ProtocolInfo::PROTOCOL_387){
	        	                     	        $this->get(1);
	        	                        	    $this->get(1);
	        	                        	    $this->getLFloat();
									    	}
	                                	}
	                            	}
	                        	}
	                    	}
		                }
	            	}
                }
	    	}

	        $this->levelId = $this->getString();
	        $this->worldName = $this->getString();
	    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_110){
	            $this->premiumWorldTemplateId = $this->getString();
	         	$this->isTrial = $this->getBool();
	   	     	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_388){
	   	         	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_419){
	   	            	$this->playerMovementSettings = PlayerMovementSettings::read($this);
	   	         	}else{
	         	    	$this->isMovementServerAuthoritative = $this->getBool();
	   	        	}
	   	    	}
	        	 $this->currentTick = $this->getLLong();
	    	}

            if($this->getProtocol() >= ProtocolInfo::PROTOCOL_130){
	            $this->enchantmentSeed = $this->getVarInt();

                if($this->getProtocol() >= ProtocolInfo::PROTOCOL_280){
                    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_419){
	                	$this->blockPalette = [];
	                	for($i = 0, $len = $this->getUnsignedVarInt(); $i < $len; ++$i){
		                 	$blockName = $this->getString();
		                	$state = $this->getNbtCompoundRoot();
		                	$this->blockPalette[] = new BlockPaletteEntry($blockName, $state);
	                	}
                    }elseif($this->getProtocol() >= ProtocolInfo::PROTOCOL_370){
	                	$blockTable = (new NetworkLittleEndianNBTStream())->read($this->buffer, false, $this->offset, 512);
	                	if(!($blockTable instanceof ListTag)){
		                	throw new UnexpectedValueException("Wrong block table root NBT tag type");
	                	}
	                	$this->blockTable = $blockTable;
                    }else{
	                	$this->blockTable = [];
	                	for($i = 0, $count = $this->getUnsignedVarInt(); $i < $count; ++$i){
		                	$id = $this->getString();
		                	$data = $this->getSignedLShort();
		                	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_360){
		                    	$legacy_id = $this->getSignedLShort();
			                }

		                	$this->blockTable[$i] = ["name" => $id, "data" => $data, "legacy_id" => $legacy_id ?? 0];
	                	}
	            	}
	            	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_360 && $this->getProtocol() < ProtocolInfo::PROTOCOL_776){
		                $this->itemTable = [];
	                	for($i = 0, $count = $this->getUnsignedVarInt(); $i < $count; ++$i){
		                	$id = $this->getString();
		                	$legacyId = $this->getSignedLShort();
		                	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_419){
		                    	$this->getByte();
		                	}

		                	$this->itemTable[$id] = $legacyId;
	                	}
	            	}
                    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_282){
	                	$this->multiplayerCorrelationId = $this->getString();
	                	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_392){
	        	            $this->enableNewInventorySystem = $this->getBool();
	        	            if($this->getProtocol() >= ProtocolInfo::PROTOCOL_440){
	        	                $this->serverSoftwareVersion = $this->getString();
	        	                if($this->getProtocol() >= ProtocolInfo::PROTOCOL_526){
	        	                    $this->playerActorProperties = $this->getNbtCompoundRoot();
	        	                }
						    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_475){
							    	$this->blockPaletteChecksum = $this->getLLong();
							    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_526){
								        $this->worldTemplateId = $this->getUUID();
								        if($this->getProtocol() >= ProtocolInfo::PROTOCOL_544){
								            $this->enableClientSideChunkGeneration = $this->getBool();
									    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_582){
									    		$this->blockNetworkIdsAreHashes = $this->getBool();
									    		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_827 && $this->getProtocol() < ProtocolInfo::PROTOCOL_898){
									    			$this->enableTickDeathSystems = $this->getBool();
									    		}
								    			if($this->getProtocol() >= ProtocolInfo::PROTOCOL_589){
									   			$this->networkPermissions = NetworkPermissions::decode($this);
									   			if($this->getProtocol() >= ProtocolInfo::PROTOCOL_924){
									   				if($this->getBool()){
									   					if($this->getBool()){
									   						$this->getString(); $this->getUUID(); $this->getString(); $this->getString(); $this->getString();
									   					}
									   				}
									   				$this->serverIdentifier = $this->getString();
									   				$this->scenarioIdentifier = $this->getString();
									   				$this->worldIdentifier = $this->getString();
									   				$this->ownerIdentifier = $this->getString();
									   			}
									    		}
									    	}
								        }
							    	}
						    	}
	        	            }
	                	}
	            	}
                }
            }
	    }elseif($this->getProtocol() < ProtocolInfo::PROTOCOL_81){
	        $this->seed = $this->getInt();
	        $this->spawnSettings = SpawnSettings::read($this);
	        $this->generator = $this->getInt();
	        $this->worldGamemode = $this->getInt();
	        $this->entityRuntimeId = $this->getEntityRuntimeId();
	        $this->spawnX = $this->getInt();
	        $this->spawnY = $this->getInt();
	        $this->spawnZ = $this->getInt();
	        $this->playerPosition = $this->getVector3();
	        $this->getByte(); // unknown trailing byte in 0.14
	    }else{
	        $this->seed = $this->getInt();
	    	$this->spawnSettings = SpawnSettings::read($this);
		    $this->generator = $this->getInt();
		    $this->worldGamemode = $this->getInt();
	    	$this->entityRuntimeId = $this->getEntityRuntimeId();
	    	$this->spawnX = $this->getInt();
	    	$this->spawnY = $this->getInt();
	    	$this->spawnZ = $this->getInt();
	    	$this->playerPosition = $this->getVector3();
	    	$this->hasAchievementsDisabled = $this->getBool();
	    	$this->dayCycleStopTime = $this->getBool();
	    	$this->eduMode = $this->getBool();
	    	$this->levelId = $this->getShortString();
	    }
	}

	protected function encodePayload(){
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_2193){
			$this->encodePayload2225();
			return;
		}
	    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
	    	$this->putEntityUniqueId($this->entityUniqueId);
	    	$this->putEntityRuntimeId($this->entityRuntimeId);
	    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_110){
		        $this->putVarInt($this->playerGamemode);
	    	}

	    	$this->putVector3($this->playerPosition);

            $this->putLFloat($this->pitch);
            $this->putLFloat($this->yaw);

	    	
	    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_503){
	    	    $this->putLLong($this->seed);
	    	}else{
	        	$this->putVarInt($this->seed);
	    	}
	    	if($this->getProtocol() === ProtocolInfo::PROTOCOL_400){
                $this->putByte(0);
                $this->putByte(0);
                $this->putString("");
	    	}
	        $this->spawnSettings->write($this);
	    	$this->putVarInt($this->generator);
	    	$this->putVarInt($this->worldGamemode);
	    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_671){
                $this->putBool($this->hardcore);
		    }
		    $this->putVarInt($this->difficulty);
		    $this->putBlockPosition($this->spawnX, $this->spawnY, $this->spawnZ);
            $this->putBool($this->hasAchievementsDisabled);
	    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_534){
		    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_618){
			    	$this->putVarInt($this->editorWorldType);
		    	}else{
                    $this->putBool($this->isEditorMode);
		    	}
		    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_582){
                    $this->putBool($this->createdInEditorMode);
                    $this->putBool($this->exportedFromEditorMode);
		    	}
	    	}

		    $this->putVarInt($this->time);
	    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_370){
		        if($this->getProtocol() === ProtocolInfo::PROTOCOL_400){
                    $this->putByte(0);
		        }
		        $this->putVarInt($this->eduEditionOffer);
	    	}else{
                $this->putBool($this->eduMode);
	    	}
	    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_260 && $this->vanillaVersion != '1.2.20.1'){
                $this->putBool($this->hasEduFeaturesEnabled);
	        	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_401){
	    	        $this->putString($this->eduProductUUID);
	        	}
	    	}
	    	($this->buffer .= (pack("g", $this->rainLevel)));
	    	($this->buffer .= (pack("g", $this->lightningLevel)));
		    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_332){
                $this->putBool($this->hasConfirmedPlatformLockedContent);
		    }
	    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_130){
                $this->putBool($this->isMultiplayerGame);
                $this->putBool($this->hasLANBroadcast);
	        	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_330){
	            	$this->putVarInt($this->xboxLiveBroadcastMode);
		            $this->putVarInt($this->platformBroadcastMode);
	            	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_392 && $this->getProtocol() < ProtocolInfo::PROTOCOL_400){
                        $this->putByte(0);
	            	}
	        	} else {
                    $this->putBool($this->hasXboxLiveBroadcast);
	        	}
	    	}
            $this->putBool($this->commandsEnabled);
            $this->putBool($this->isTexturePacksRequired);
	    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_110){
		        $this->putGameRules($this->gameRules, true);
		        if($this->getProtocol() >= ProtocolInfo::PROTOCOL_130){
    		        if($this->getProtocol() >= ProtocolInfo::PROTOCOL_419){
	    	            $this->experiments->write($this);
		            }
                    $this->putBool($this->hasBonusChestEnabled);
    	        	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_132){
                        $this->putBool($this->hasStartWithMapEnabled);
	            	}
    	        	if($this->getProtocol() < ProtocolInfo::PROTOCOL_330){
                        $this->putBool($this->hasTrustPlayersEnabled);
	            	}
    	        	$this->putVarInt($this->defaultPlayerPermission);
	            	if($this->getProtocol() < ProtocolInfo::PROTOCOL_330){
		                $this->putVarInt($this->xboxLiveBroadcastMode);
	    	        }
	    	        if($this->getProtocol() !== ProtocolInfo::PROTOCOL_201 && $this->getProtocol() >= ProtocolInfo::PROTOCOL_200){
                        $this->putLInt($this->serverChunkTickRadius);
	    	        }
	    	        if($this->getProtocol() < ProtocolInfo::PROTOCOL_330){
                        $this->putBool($this->hasPlatformBroadcast);
	        	        $this->putVarInt($this->platformBroadcastMode);
                        $this->putBool($this->xboxLiveBroadcastIntent);
	    	        }
	    	        if($this->getProtocol() >= ProtocolInfo::PROTOCOL_260 && $this->vanillaVersion != '1.2.20.1'){
                        $this->putBool($this->hasLockedBehaviorPack);
                        $this->putBool($this->hasLockedResourcePack);
                        $this->putBool($this->isFromLockedWorldTemplate);
	                	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_290){
                            $this->putBool($this->useMsaGamertagsOnly);
	                    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_311){
                                $this->putBool($this->isFromWorldTemplate);
                                $this->putBool($this->isWorldTemplateOptionLocked);
    	                    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_361){
                                    $this->putBool($this->onlySpawnV1Villagers);
	                            	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_544){
                                        $this->putBool($this->disablePersona);
                                        $this->putBool($this->disableCustomSkins);
	                        	        if($this->getProtocol() >= ProtocolInfo::PROTOCOL_567){
                                            $this->putBool($this->muteEmoteAnnouncements);
	                    	            }
	                    	        }
    	                        	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_370){
	            	                    $this->putString($this->vanillaVersion);
                                        if($this->getProtocol() >= ProtocolInfo::PROTOCOL_392){
                                            $this->putLInt($this->limitedWorldWidth);
                                            $this->putLInt($this->limitedWorldLength);
	                                    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_400){
                                                $this->putBool($this->isNewNether);
	                                        	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_407){
	                                    	        if($this->getProtocol() >= ProtocolInfo::PROTOCOL_465){
	                                    	            ($this->eduSharedUriResource ?? new EducationUriResource("", ""))->write($this);
	                                	            }
                                                    $this->putBool($this->experimentalGameplayOverride !== null);
    	                                	        if($this->experimentalGameplayOverride !== null){
                                                        $this->putBool($this->experimentalGameplayOverride);
	                                    	        }
	                                    	        if($this->getProtocol() >= ProtocolInfo::PROTOCOL_544){
                                                        $this->putByte($this->chatRestrictionLevel);
                                                        $this->putBool($this->disablePlayerInteractions);
						    					    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_685 && $this->getProtocol() < ProtocolInfo::PROTOCOL_924){
							    					    	$this->putString($this->serverIdentifier ?? "");
								    				    	$this->putString($this->worldIdentifier ?? "");
									    			    	$this->putString($this->scenarioIdentifier ?? "");
									    			    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_818){
									    			    		$this->putString($this->ownerIdentifier ?? "");
									    			    	}
										    	    	}
	                                	            }
	                                        	}
                                            }
                                        }else{
	                                    	if($this->getProtocol() === ProtocolInfo::PROTOCOL_386 || $this->getProtocol() === ProtocolInfo::PROTOCOL_387){
                                               $this->putByte(0);
                                               $this->putByte(1);
			                                	$this->putLFloat(0);
	                            	        }
								    	}
                                    }
	                        	}
	                    	}
	                	}
	             	}
	        	}
            }

		    $this->putString($this->levelId);
		    $this->putString($this->worldName);
		    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_110){
                $this->putString($this->premiumWorldTemplateId);
                $this->putBool($this->isTrial);
		        if($this->getProtocol() >= ProtocolInfo::PROTOCOL_388){
		            if($this->getProtocol() >= ProtocolInfo::PROTOCOL_419){
		                $this->playerMovementSettings->write($this);
		            }else{
                        $this->putBool($this->isMovementServerAuthoritative);
			    	}
		        }
                $this->putLLong($this->currentTick);
		    }
            if($this->getProtocol() >= ProtocolInfo::PROTOCOL_130){
	        	$this->putVarInt($this->enchantmentSeed);

                if($this->getProtocol() >= ProtocolInfo::PROTOCOL_280){
                    if($this->getProtocol() < ProtocolInfo::PROTOCOL_419){
                        $palette = BlockPalette::getPalette($this->getProtocol());
                        $this->put($palette::getEncodedPalette());
                    }else{
	                	$this->putUnsignedVarInt(count($this->blockPalette));
	                	$nbtWriter = new NetworkLittleEndianNBTStream();
	                	foreach($this->blockPalette as $entry){
		                	$this->putString($entry->getName());
		                	$this->put($nbtWriter->write($entry->getStates()));
	                	}
                    }
	            	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_360 && $this->getProtocol() < ProtocolInfo::PROTOCOL_776){
	        	        if($this->getProtocol() >= ProtocolInfo::PROTOCOL_419){
	        	            $palette = ItemPalette::getPalette($this->getProtocol());
	        	            $this->put($palette::getEncodedPalette());
	        	        }else{
	            	        if($this->itemTable === null){
		                    	if(self::$itemTableCache === null){
			                    	self::$itemTableCache = self::serializeItemTable(json_decode(file_get_contents(RESOURCE_PATH . '/vanilla/item_id_map.json'), true));
		                     	}
                                $this->put(self::$itemTableCache);
	                    	}else{
                                $this->put(self::serializeItemTable($this->itemTable));
	                    	}
	        	        }
		            }
                    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_282){
	    	            $this->putString($this->multiplayerCorrelationId);
	    	            if($this->getProtocol() >= ProtocolInfo::PROTOCOL_392){
                            $this->putBool($this->enableNewInventorySystem);
	    	                if($this->getProtocol() >= ProtocolInfo::PROTOCOL_440){
	    	                    $this->putString($this->serverSoftwareVersion);
	    	                    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_526){
	    	                        $this->put((new NetworkLittleEndianNBTStream())->write($this->playerActorProperties));
	    	                    }
						    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_475){
							    	$this->putLLong($this->blockPaletteChecksum);
							    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_526){
								        $this->putUUID($this->worldTemplateId);
								        if($this->getProtocol() >= ProtocolInfo::PROTOCOL_544){
                                            $this->putBool($this->enableClientSideChunkGeneration);
									    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_582){
                                                $this->putBool($this->blockNetworkIdsAreHashes);
									    		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_827 && $this->getProtocol() < ProtocolInfo::PROTOCOL_898){
									    			$this->putBool($this->enableTickDeathSystems ?? false);
									    		}
									    		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_589){
							    					$this->networkPermissions->encode($this);
							    					if($this->getProtocol() >= ProtocolInfo::PROTOCOL_924){
							    						$this->putBool(false);
							    						$this->putString($this->serverIdentifier ?? "");
							    						$this->putString($this->scenarioIdentifier ?? "");
							    						$this->putString($this->worldIdentifier ?? "");
							    						$this->putString($this->ownerIdentifier ?? "");
							    					}
										    	}
									    	}
								        }
							    	}
						    	}
	    	                }
	    	            }
	    	        }
                }
            }
	    }elseif($this->getProtocol() < ProtocolInfo::PROTOCOL_81){
	    	$this->putInt($this->seed);
	    	$this->spawnSettings->write($this);
		    $this->putInt($this->generator);
		    $this->putInt($this->worldGamemode);
	    	$this->putEntityRuntimeId($this->entityRuntimeId);
	    	$this->putInt($this->spawnX);
	    	$this->putInt($this->spawnY);
	    	$this->putInt($this->spawnZ);
	    	$this->putVector3($this->playerPosition);
	    	$this->putByte(0);
	    }else{
	    	$this->putInt($this->seed);
	    	$this->spawnSettings->write($this);
		    $this->putInt($this->generator);
		    $this->putInt($this->worldGamemode);
	    	$this->putEntityRuntimeId($this->entityRuntimeId);
	    	$this->putInt($this->spawnX);
	    	$this->putInt($this->spawnY);
	    	$this->putInt($this->spawnZ);
	    	$this->putVector3($this->playerPosition);
	    	$this->putBool($this->hasAchievementsDisabled);
	    	$this->putBool($this->dayCycleStopTime);
	    	$this->putBool($this->eduMode);
	    	$this->putShortString($this->levelId);
	    }
	}

	private static function serializeItemTable(array $table) : string{
		$stream = new NetworkBinaryStream();
		$stream->putUnsignedVarInt(count($table));
		foreach($table as $name => $legacyId){
			$stream->putString($name);
			$stream->putLShort($legacyId);
		}
		return $stream->getBuffer();
	}

	protected function encodePayload2225() : void{
		$this->putEntityUniqueId($this->entityUniqueId);
		$this->putEntityRuntimeId($this->entityRuntimeId);
		$this->putVarInt($this->playerGamemode);

		$this->putVector3($this->playerPosition);

		$this->putLFloat($this->pitch);
		$this->putLFloat($this->yaw);

		
		$this->putLLong($this->seed);
		$this->spawnSettings->write($this);
		$this->putVarInt($this->generator);
		$this->putVarInt($this->worldGamemode);
		$this->putBool($this->hardcore);
		$this->putVarInt($this->difficulty);
		$this->putBlockPosition($this->spawnX, $this->spawnY, $this->spawnZ);
		$this->putBool($this->hasAchievementsDisabled);
		$this->putVarInt($this->editorWorldType);
		$this->putBool($this->createdInEditorMode);
		$this->putBool($this->exportedFromEditorMode);
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_2225){
			$this->putByte($this->editorLevelMigrationVersion ?? 0);
		}
		$this->putVarInt($this->time);
		$this->putVarInt($this->eduEditionOffer);
		$this->putBool($this->hasEduFeaturesEnabled);
		$this->putString($this->eduProductUUID ?? "");
		$this->putLFloat($this->rainLevel);
		$this->putLFloat($this->lightningLevel);
		$this->putBool($this->hasConfirmedPlatformLockedContent);
		$this->putBool($this->isMultiplayerGame);
		$this->putBool($this->hasLANBroadcast);
		$this->putVarInt($this->xboxLiveBroadcastMode);
		$this->putVarInt($this->platformBroadcastMode);
		$this->putBool($this->commandsEnabled);
		$this->putBool($this->isTexturePacksRequired);
		$this->putGameRules($this->gameRules, true);
		$this->experiments->write($this);
		$this->putBool($this->hasBonusChestEnabled);
		$this->putBool($this->hasStartWithMapEnabled);
		$this->putByte($this->defaultPlayerPermission);
		$this->putLInt($this->serverChunkTickRadius);
		$this->putBool($this->hasLockedBehaviorPack);
		$this->putBool($this->hasLockedResourcePack);
		$this->putBool($this->isFromLockedWorldTemplate);
		$this->putBool($this->useMsaGamertagsOnly);
		$this->putBool($this->isFromWorldTemplate);
		$this->putBool($this->isWorldTemplateOptionLocked);
		$this->putBool($this->onlySpawnV1Villagers);
		$this->putBool($this->disablePersona);
		$this->putBool($this->disableCustomSkins);
		$this->putBool($this->muteEmoteAnnouncements);
		$this->putString($this->vanillaVersion);
		$this->putLInt($this->limitedWorldWidth);
		$this->putLInt($this->limitedWorldLength);
		$this->putBool($this->isNewNether);
		($this->eduSharedUriResource ?? new EducationUriResource("", ""))->write($this);
		$this->putBool($this->experimentalGameplayOverride !== null);
		if($this->experimentalGameplayOverride !== null){
			$this->putBool($this->experimentalGameplayOverride);
		}
		$this->putByte($this->chatRestrictionLevel);
		$this->putBool($this->disablePlayerInteractions);
		$this->putVarInt($this->serverEditorConnectionPolicy ?? 0);
		$this->putBool($this->allowAnonymousBlockDropsInEditorWorlds ?? false);

		
		$this->putString($this->levelId);
		$this->putString($this->worldName);
		$this->putString($this->premiumWorldTemplateId);
		$this->putBool($this->isTrial);
		$this->playerMovementSettings->write($this);
		$this->putLLong($this->currentTick);
		$this->putVarInt($this->enchantmentSeed);

		
		if(count($this->blockPalette) > 0){
			$this->putUnsignedVarInt(count($this->blockPalette));
			$nbtWriter = new NetworkLittleEndianNBTStream();
			foreach($this->blockPalette as $entry){
				$this->putString($entry->getName());
				$this->put($nbtWriter->write($entry->getStates()));
			}
		}else{
			$this->put(self::getEncodedBlockPalette($this->getProtocol()));
		}

		
		$this->putString($this->multiplayerCorrelationId);
		$this->putBool($this->enableNewInventorySystem);
		$this->putString($this->serverSoftwareVersion);
		$this->put((new NetworkLittleEndianNBTStream())->write($this->playerActorProperties ?? new CompoundTag("")));
		$this->putLLong($this->blockPaletteChecksum ?? 0);
		$this->putUUID($this->worldTemplateId ?? \pocketmine\utils\UUID::fromBinary(str_repeat("\x00", 16), 0));
		$this->putBool($this->enableClientSideChunkGeneration);
		$this->putBool($this->blockNetworkIdsAreHashes);
		$this->networkPermissions->encode($this);

		
		$this->putBool(false);

		
		$this->putString($this->serverIdentifier ?? "");
		$this->putString($this->scenarioIdentifier ?? "");
		$this->putString($this->worldIdentifier ?? "");
		$this->putString(""); 
	}

	protected function decodePayload2225() : void{
		$this->entityUniqueId = $this->getEntityUniqueId();
		$this->entityRuntimeId = $this->getEntityRuntimeId();
		$this->playerGamemode = $this->getVarInt();

		$this->playerPosition = $this->getVector3();

		$this->pitch = $this->getLFloat();
		$this->yaw = $this->getLFloat();

		
		$this->seed = $this->getLLong();
		$this->spawnSettings = SpawnSettings::read($this);
		$this->generator = $this->getVarInt();
		$this->worldGamemode = $this->getVarInt();
		$this->hardcore = $this->getBool();
		$this->difficulty = $this->getVarInt();
		$this->getBlockPosition($this->spawnX, $this->spawnY, $this->spawnZ);
		$this->hasAchievementsDisabled = $this->getBool();
		$this->editorWorldType = $this->getVarInt();
		$this->createdInEditorMode = $this->getBool();
		$this->exportedFromEditorMode = $this->getBool();
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_2225){
			$this->editorLevelMigrationVersion = $this->getByte();
		}
		$this->time = $this->getVarInt();
		$this->eduEditionOffer = $this->getVarInt();
		$this->hasEduFeaturesEnabled = $this->getBool();
		$this->eduProductUUID = $this->getString();
		$this->rainLevel = $this->getLFloat();
		$this->lightningLevel = $this->getLFloat();
		$this->hasConfirmedPlatformLockedContent = $this->getBool();
		$this->isMultiplayerGame = $this->getBool();
		$this->hasLANBroadcast = $this->getBool();
		$this->xboxLiveBroadcastMode = $this->getVarInt();
		$this->platformBroadcastMode = $this->getVarInt();
		$this->commandsEnabled = $this->getBool();
		$this->isTexturePacksRequired = $this->getBool();
		$this->gameRules = $this->getGameRules(true);
		$this->experiments = Experiments::read($this);
		$this->hasBonusChestEnabled = $this->getBool();
		$this->hasStartWithMapEnabled = $this->getBool();
		$this->defaultPlayerPermission = $this->getByte();
		$this->serverChunkTickRadius = $this->getLInt();
		$this->hasLockedBehaviorPack = $this->getBool();
		$this->hasLockedResourcePack = $this->getBool();
		$this->isFromLockedWorldTemplate = $this->getBool();
		$this->useMsaGamertagsOnly = $this->getBool();
		$this->isFromWorldTemplate = $this->getBool();
		$this->isWorldTemplateOptionLocked = $this->getBool();
		$this->onlySpawnV1Villagers = $this->getBool();
		$this->disablePersona = $this->getBool();
		$this->disableCustomSkins = $this->getBool();
		$this->muteEmoteAnnouncements = $this->getBool();
		$this->vanillaVersion = $this->getString();
		$this->limitedWorldWidth = $this->getLInt();
		$this->limitedWorldLength = $this->getLInt();
		$this->isNewNether = $this->getBool();
		$this->eduSharedUriResource = EducationUriResource::read($this);
		if($this->getBool()){
			$this->experimentalGameplayOverride = $this->getBool();
		}
		$this->chatRestrictionLevel = $this->getByte();
		$this->disablePlayerInteractions = $this->getBool();
		$this->serverEditorConnectionPolicy = $this->getVarInt();
		$this->allowAnonymousBlockDropsInEditorWorlds = $this->getBool();

		
		$this->levelId = $this->getString();
		$this->worldName = $this->getString();
		$this->premiumWorldTemplateId = $this->getString();
		$this->isTrial = $this->getBool();
		$this->playerMovementSettings = PlayerMovementSettings::read($this);
		$this->currentTick = $this->getLLong();
		$this->enchantmentSeed = $this->getVarInt();

		
		$this->blockPalette = [];
		$nbtReader = new NetworkLittleEndianNBTStream();
		for($i = 0, $len = $this->getUnsignedVarInt(); $i < $len; ++$i){
			$blockName = $this->getString();
			$state = $nbtReader->read($this->buffer, false, $this->offset, 512);
			$this->blockPalette[] = new BlockPaletteEntry($blockName, $state);
		}

		
		$this->multiplayerCorrelationId = $this->getString();
		$this->enableNewInventorySystem = $this->getBool();
		$this->serverSoftwareVersion = $this->getString();
		$this->playerActorProperties = (new NetworkLittleEndianNBTStream())->read($this->buffer, false, $this->offset, 512);
		$this->blockPaletteChecksum = $this->getLLong();
		$this->worldTemplateId = $this->getUUID();
		$this->enableClientSideChunkGeneration = $this->getBool();
		$this->blockNetworkIdsAreHashes = $this->getBool();
		$this->networkPermissions = NetworkPermissions::decode($this);

		if($this->getBool()){ 
			
		}

		$this->serverIdentifier = $this->getString();
		$this->scenarioIdentifier = $this->getString();
		$this->worldIdentifier = $this->getString();
		$this->getString(); 
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleStartGame($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
