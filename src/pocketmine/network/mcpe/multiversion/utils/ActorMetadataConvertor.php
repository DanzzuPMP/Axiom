<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\multiversion\utils;

use pocketmine\network\mcpe\multiversion\constants\ActorMetadataList;
use pocketmine\network\mcpe\protocol\ProtocolInfo;
use function array_search;
use function decbin;
use function max;
use function strlen;
use function strrev;
use Closure;
use SplFixedArray;

final class ActorMetadataConvertor{
	private function __construct(){
		
	}

	public static $actorMetadataProperties = [];
	public static $actorMetadataFlags = [];

	public static function init(array $usedProperties, array $usedFlags) : void{
		$lastFlags = null;
		foreach(ActorMetadataList::FLAGS as $protocol => $flags){
			self::$actorMetadataFlags[$protocol] = new SplFixedArray(max($usedFlags) + 1);

			if($lastFlags !== null){
				foreach($flags as $flagName => $magic){
					if(($old = array_search($magic, $lastFlags, true)) !== false){
						unset($lastFlags[$old]);
					}

					$lastFlags[$flagName] = $magic;
				}

				$flags = $lastFlags;
			}

			foreach($usedFlags as $flagName => $magic){
				if(isset($flags[$flagName])){
					self::$actorMetadataFlags[$protocol][$magic] = $flags[$flagName];
				}
			}

			$lastFlags = $flags;
		}

		$lastProperties = null;
		foreach(ActorMetadataList::METADATA as $protocol => $properties){
			self::$actorMetadataProperties[$protocol] = new SplFixedArray(max($usedProperties) + 1);

			if($lastProperties !== null){
				foreach($properties as $propertyName => $magic){
					if(($old = array_search($magic, $lastProperties, true)) !== false){
						unset($lastProperties[$old]);
					}

					$lastProperties[$propertyName] = $magic;
				}

				$properties = $lastProperties;
			}

			foreach($usedProperties as $propertyName => $magic){
				if(isset($properties[$propertyName])){
					self::$actorMetadataProperties[$protocol][$magic] = $properties[$propertyName];
				}
			}

			$lastProperties = $properties;
		}

		krsort(self::$actorMetadataFlags);
		krsort(self::$actorMetadataProperties);
	}

	public static function getMetadataProperties(int $protocol, bool $rollback = false) : Closure{
		$protocol = max($protocol, ProtocolInfo::PROTOCOL_81);
		foreach(self::$actorMetadataProperties as $metadataProtocol => $protocolMetadataProperties){
			if($protocol >= $metadataProtocol){
				break;
			}
		}

		if(!isset($protocolMetadataProperties)){
			return function(array $metadataProperties) : array{
				return $metadataProperties;
			};
		}

		if($rollback){
			$protocolMetadataProperties = $protocolMetadataProperties->toArray();
			return function(array $metadataProperties) use ($protocolMetadataProperties) : array{
				$newMetadataProperties = [];

				foreach($metadataProperties as $magic => $value){
					if(($newIndex = array_search($magic, $protocolMetadataProperties, true)) !== false){
						$newMetadataProperties[$newIndex] = $value;
					}
				}

				return $newMetadataProperties;
			};
		}else{
			return function(array $metadataProperties) use ($protocolMetadataProperties) : array{
				$newMetadataProperties = [];

				foreach($metadataProperties as $magic => $value){
					if(isset($protocolMetadataProperties[$magic])){
						$newMetadataProperties[$protocolMetadataProperties[$magic]] = $value;
					}
				}

				return $newMetadataProperties;
			};
		}
	}

	public static function getMetadataFlags(int $protocol, bool $rollback = false) : Closure{
		$protocol = max($protocol, ProtocolInfo::PROTOCOL_81);
		foreach(self::$actorMetadataFlags as $metadataProtocol => $protocolMetadataFlags){
			if($protocol >= $metadataProtocol){
				break;
			}
		}

		if(!isset($protocolMetadataFlags)){
			return function(?int &$flags, ?int &$flags2) : void{

			};
		}

		if($rollback){
			$protocolMetadataFlags = $protocolMetadataFlags->toArray();
			return function(?int &$flags, ?int &$flags2) use ($protocolMetadataFlags) : void{
				$newFlags = ($flags !== null) ? 0 : null;
				$newFlags2 = ($flags2 !== null) ? 0 : null;
				if($flags !== null){
					$flagsBinary = strrev(decbin($flags));

					for($i = 0, $len = strlen($flagsBinary); $i < $len; ++$i){
						if($flagsBinary[$i] === "1"){
							$flag = array_search($i, $protocolMetadataFlags, true);
							if($flag !== false){
							    if($flag >= 64){
								    $newFlags2 |= (1 << ($flag % 64));
						    	}else{
							    	$newFlags |= (1 << $flag);
								}
							}
						}
					}
				}

				if($flags2 !== null){
                    if($flags2 == 0){
                        $newFlags2 |= 0;
                    }else{
						$flagsBinary = strrev(decbin($flags2));

						for($i = 0, $len = strlen($flagsBinary); $i < $len; ++$i){
							if($flagsBinary[$i] === "1"){
                                $i += 64;
								$flag = array_search($i, $protocolMetadataFlags, true);
								if($flag !== false){
							    	if($flag >= 64){
								    	$newFlags2 |= (1 << ($flag % 64));
							    	}else{
                                        $newFlags |= (1 << $flag);
									}
                                }
							}
						}
					}
				}

				$flags = $newFlags;
				$flags2 = $newFlags2;
			};
		}else{
			return function(?int &$flags, ?int &$flags2) use ($protocolMetadataFlags) : void{
				$newFlags = ($flags !== null) ? 0 : null;
				$newFlags2 = ($flags2 !== null) ? 0 : null;
				if($flags !== null){
					$flagsBinary = strrev(decbin($flags));

					for($i = 0, $len = strlen($flagsBinary); $i < $len; ++$i){
						if($flagsBinary[$i] === "1" and isset($protocolMetadataFlags[$i])){
							$flag = $protocolMetadataFlags[$i];
							if($flag >= 64){
								$newFlags2 |= (1 << ($flag % 64));
							}else{
								$newFlags |= (1 << $flag);
							}
						}
					}
				}

				if($flags2 !== null){
                    if($flags2 == 0){
                        $newFlags2 |= 0;
                    }else{
					    $flagsBinary = strrev(decbin($flags2));

					    for($i = 0, $len = strlen($flagsBinary); $i < $len; ++$i){
							if($flagsBinary[$i] === "1"){
								$i += 64;
								if(isset($protocolMetadataFlags[$i])){
							    	$flag = $protocolMetadataFlags[$i];
							    	if($flag >= 64){
								    	$newFlags2 |= (1 << ($flag % 64));
							    	}else{
                                        $newFlags |= (1 << $flag);
									}
                                }
							}
						}
					}
				}

				$flags = $newFlags;
				$flags2 = $newFlags2;
			};
		}
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
