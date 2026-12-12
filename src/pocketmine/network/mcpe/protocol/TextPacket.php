<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\multiversion\MultiversionEnums;
use pocketmine\network\mcpe\NetworkSession;
use UnexpectedValueException;
use function count;

class TextPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::TEXT_PACKET;

	public const CATEGORY_MESSAGE_ONLY = 0;
	public const CATEGORY_AUTHORED_MESSAGE = 1;
	public const CATEGORY_MESSAGE_WITH_PARAMETERS = 2;

	private static array $categoryDummyStrings = [
		self::CATEGORY_MESSAGE_ONLY => [
			'raw',
			'tip',
			'systemMessage',
			'textObjectWhisper',
			'textObjectAnnouncement',
			'textObject'
		],
		self::CATEGORY_AUTHORED_MESSAGE => [
			'chat',
			'whisper',
			'announcement'
		],
		self::CATEGORY_MESSAGE_WITH_PARAMETERS => [
			'translate',
			'popup',
			'jukeboxPopup',
		]
	];

	public const TYPE_RAW = 0;
	public const TYPE_CHAT = 1;
	public const TYPE_TRANSLATION = 2;
	public const TYPE_POPUP = 3;
	public const TYPE_JUKEBOX_POPUP = 4;
	public const TYPE_TIP = 5;
	public const TYPE_SYSTEM = 6;
	public const TYPE_WHISPER = 7;
	public const TYPE_ANNOUNCEMENT = 8;
	public const TYPE_JSON_WHISPER = 9;
	public const TYPE_JSON = 10;
	public const TYPE_JSON_ANNOUNCEMENT = 11;

	public const PARAMETERS_LIMIT = 5;

	public $type;
	public $needsTranslation = false;
	public $sourceName = "";
	public $sourceThirdPartyName = "";
	public $sourcePlatform = 0;
	public $message = "";
	public $parameters = [];
	public $xboxUserId = "";
	public $platformChatId = "";
	public $filteredMessage = null;
	public $queue = false;

	protected function decodePayload(){
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_898){
			$this->needsTranslation = $this->getBool();

			$category = $this->getByte();
			if($this->getProtocol() < ProtocolInfo::PROTOCOL_924 && isset(self::$categoryDummyStrings[$category])){
				foreach(self::$categoryDummyStrings[$category] as $dummyString){
					$this->getString();
				}
			}
			$this->type = $this->getByte();
			switch($this->type){
				case self::TYPE_CHAT:
				case self::TYPE_WHISPER:
				case self::TYPE_ANNOUNCEMENT:
					$this->sourceName = $this->getString();
					$this->message = $this->getString();
					break;
				case self::TYPE_RAW:
				case self::TYPE_TIP:
				case self::TYPE_SYSTEM:
				case self::TYPE_JSON_WHISPER:
				case self::TYPE_JSON:
				case self::TYPE_JSON_ANNOUNCEMENT:
					$this->message = $this->getString();
					break;
				case self::TYPE_TRANSLATION:
				case self::TYPE_POPUP:
				case self::TYPE_JUKEBOX_POPUP:
					$this->message = $this->getString();
					$count = $this->getUnsignedVarInt();
					if($count > 128){
						throw new UnexpectedValueException("Too many translation parameters count: $count");
					}
					for($i = 0; $i < $count; ++$i){
						$this->parameters[] = $this->getString();
					}
					if($this->getProtocol() >= ProtocolInfo::PROTOCOL_2259){
						$this->queue = $this->getBool();
					}
					break;
			}

			$this->xboxUserId = $this->getString();
			$this->platformChatId = $this->getString();
			if($this->getBool()){
				$this->filteredMessage = $this->getString();
			}else{
				$this->filteredMessage = null;
			}
			return;
		}

		$this->type = MultiversionEnums::getMessageType($this->getProtocol(), $this->getByte());
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_130){
            $this->needsTranslation = $this->getBool();
		}
		switch($this->type){
			case self::TYPE_CHAT:
			case self::TYPE_WHISPER:
			case self::TYPE_ANNOUNCEMENT:
				$this->sourceName = $this->getProtocol() >= ProtocolInfo::PROTOCOL_90 ? $this->getString() : $this->getShortString();
				if($this->getProtocol() !== ProtocolInfo::PROTOCOL_201 && $this->getProtocol() >= ProtocolInfo::PROTOCOL_200 && $this->getProtocol() < ProtocolInfo::PROTOCOL_290){
		        	$this->sourceThirdPartyName = $this->getString();
		        	$this->sourcePlatform = $this->getVarInt();
				}
			case self::TYPE_RAW:
			case self::TYPE_TIP:
			case self::TYPE_SYSTEM:
			case self::TYPE_JSON_WHISPER:
			case self::TYPE_JSON:
			case self::TYPE_JSON_ANNOUNCEMENT:
				$this->message = $this->getProtocol() >= ProtocolInfo::PROTOCOL_90 ? $this->getString() : $this->getShortString();
				break;
			case self::TYPE_POPUP:
			    if($this->getProtocol() < ProtocolInfo::PROTOCOL_134){
			        if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
			            $this->sourceName = $this->getString();
			            $this->message = $this->getString();
			        }else{
			            $this->sourceName = $this->getShortString();
			            $this->message = $this->getShortString();
			        }
			        break;
			    }
			case self::TYPE_TRANSLATION:
			case self::TYPE_JUKEBOX_POPUP:
				$this->message = $this->getProtocol() >= ProtocolInfo::PROTOCOL_90 ? $this->getString() : $this->getShortString();
				$count = $this->getProtocol() >= ProtocolInfo::PROTOCOL_90 ? $this->getUnsignedVarInt() : $this->getByte();
				if($count > self::PARAMETERS_LIMIT){
					throw new UnexpectedValueException("Too many translation parameters count: $count");
				}
				for($i = 0; $i < $count; ++$i){
					$this->parameters[] = $this->getProtocol() >= ProtocolInfo::PROTOCOL_90 ? $this->getString() : $this->getShortString();
				}
				break;
		}

        if($this->getProtocol() >= ProtocolInfo::PROTOCOL_134){
	    	$this->xboxUserId = $this->getString();
	    	if($this->getProtocol() !== ProtocolInfo::PROTOCOL_201 && $this->getProtocol() >= ProtocolInfo::PROTOCOL_200){
	        	$this->platformChatId = $this->getString();
				if($this->getProtocol() >= ProtocolInfo::PROTOCOL_685){
					$this->filteredMessage = $this->getString();
				}
	    	}
		}
	}

	protected function encodePayload(){
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_898){
			$this->putBool($this->needsTranslation);

			$category = match ($this->type) {
				self::TYPE_RAW,
				self::TYPE_TIP,
				self::TYPE_SYSTEM,
				self::TYPE_JSON_WHISPER,
				self::TYPE_JSON_ANNOUNCEMENT,
				self::TYPE_JSON => self::CATEGORY_MESSAGE_ONLY,

				self::TYPE_CHAT,
				self::TYPE_WHISPER,
				self::TYPE_ANNOUNCEMENT => self::CATEGORY_AUTHORED_MESSAGE,

				self::TYPE_TRANSLATION,
				self::TYPE_POPUP,
				self::TYPE_JUKEBOX_POPUP => self::CATEGORY_MESSAGE_WITH_PARAMETERS,

				default => self::CATEGORY_MESSAGE_ONLY
			};

			$this->putByte($category);
			if($this->getProtocol() < ProtocolInfo::PROTOCOL_924){
				foreach(self::$categoryDummyStrings[$category] as $dummyString){
					$this->putString($dummyString);
				}
			}
			$this->putByte(MultiversionEnums::getMessageTypeId($this->getProtocol(), $this->type));
			switch($this->type){
				case self::TYPE_CHAT:
				case self::TYPE_WHISPER:
				case self::TYPE_ANNOUNCEMENT:
					$this->putString($this->sourceName ?? "");
					$this->putString(($this->message ?? "") === "" ? " " : $this->message);
					break;

				case self::TYPE_RAW:
				case self::TYPE_TIP:
				case self::TYPE_SYSTEM:
				case self::TYPE_JSON_WHISPER:
				case self::TYPE_JSON:
				case self::TYPE_JSON_ANNOUNCEMENT:
					$this->putString(($this->message ?? "") === "" ? " " : $this->message);
					break;

				case self::TYPE_TRANSLATION:
				case self::TYPE_POPUP:
				case self::TYPE_JUKEBOX_POPUP:
					$this->putString(($this->message ?? "") === "" ? " " : $this->message);
					$this->putUnsignedVarInt(count($this->parameters));
					foreach($this->parameters as $p){
						$this->putString((string) $p);
					}
					if($this->getProtocol() >= ProtocolInfo::PROTOCOL_2259){
						$this->putBool((bool) ($this->queue ?? false));
					}
					break;
			}

			$this->putString($this->xboxUserId ?? "");
			$this->putString($this->platformChatId ?? "");
			if($this->filteredMessage !== null && $this->filteredMessage !== ""){
				$this->putBool(true);
				$this->putString($this->filteredMessage);
			}else{
				$this->putBool(false);
			}
			return;
		}

        $this->putByte(MultiversionEnums::getMessageTypeId($this->getProtocol(), $this->type));
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_130){
            $this->putBool($this->needsTranslation);
		}
		switch($this->type){
			case self::TYPE_CHAT:
			case self::TYPE_WHISPER:
			case self::TYPE_ANNOUNCEMENT:
			    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
			    	$this->putString($this->sourceName);
			    }else{
			        $this->putShortString($this->sourceName);
			    }
				if($this->getProtocol() !== ProtocolInfo::PROTOCOL_201 && $this->getProtocol() >= ProtocolInfo::PROTOCOL_200 && $this->getProtocol() < ProtocolInfo::PROTOCOL_290){
		        	$this->putString($this->sourceThirdPartyName);
		        	$this->putVarInt($this->sourcePlatform);
				}
			case self::TYPE_RAW:
			case self::TYPE_TIP:
			case self::TYPE_SYSTEM:
			case self::TYPE_JSON_WHISPER:
			case self::TYPE_JSON:
			case self::TYPE_JSON_ANNOUNCEMENT:
			    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
			    	$this->putString($this->message);
			    }else{
			        $this->putShortString($this->message);
			    }
				break;
			case self::TYPE_POPUP:
			    if($this->getProtocol() < ProtocolInfo::PROTOCOL_134){
			        if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
			            $this->putString($this->sourceName);
			            $this->putString($this->message);
			        }else{
			            $this->putShortString($this->sourceName);
			            $this->putShortString($this->message);
			        }
			        break;
			    }
			case self::TYPE_TRANSLATION:
			case self::TYPE_JUKEBOX_POPUP:
				if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
				    $this->putString($this->message);
			    	$this->putUnsignedVarInt(count($this->parameters));
				}else{
				    $this->putShortString($this->message);
				    $this->putByte(count($this->parameters));
				}
				foreach($this->parameters as $p){
				    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
				    	$this->putString($p);
				    }else{
				        $this->putShortString($p);
				    }
				}
				break;
		}

        if($this->getProtocol() >= ProtocolInfo::PROTOCOL_134){
	    	$this->putString($this->xboxUserId);
	    	if($this->getProtocol() !== ProtocolInfo::PROTOCOL_201 && $this->getProtocol() >= ProtocolInfo::PROTOCOL_200){
	        	$this->putString($this->platformChatId);
				if($this->getProtocol() >= ProtocolInfo::PROTOCOL_685){
					$this->putString($this->filteredMessage ?? "");
				}
	    	}
		}
	}

	public function mustBeDecoded() : bool{
		return true;
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleText($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
