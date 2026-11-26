<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;
use UnexpectedValueException;
use function count;
use function in_array;

class ResourcePackClientResponsePacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::RESOURCE_PACK_CLIENT_RESPONSE_PACKET;

	public const STATUS_REFUSED = 1;
	public const STATUS_SEND_PACKS = 2;
	public const STATUS_HAVE_ALL_PACKS = 3;
	public const STATUS_COMPLETED = 4;

	public $status;
	public $packIds = [];

	protected function decodePayload(){
		$isModern = ($this->getProtocol() >= ProtocolInfo::PROTOCOL_2225);
		if(!$isModern){
			$currOffset = $this->offset;
			try{
				$testOrdinal = $this->getUnsignedVarInt();
				if($testOrdinal <= 3 && !$this->feof()){
					$testString = $this->getString();
					if(in_array($testString, ["cancel", "downloading", "downloadingfinished", "resourcepackstackfinished"], true)){
						$isModern = true;
					}
				}
			}catch(\Throwable $e){
				
			}
			$this->offset = $currOffset;
		}

		if($isModern){
			$ordinal = $this->getUnsignedVarInt();
			$innerType = $this->getString();
			$this->status = match($innerType){
				"cancel" => self::STATUS_REFUSED,
				"downloading" => self::STATUS_SEND_PACKS,
				"downloadingfinished" => self::STATUS_HAVE_ALL_PACKS,
				"resourcepackstackfinished" => self::STATUS_COMPLETED,
				default => match($ordinal){
					0 => self::STATUS_REFUSED,
					1 => self::STATUS_SEND_PACKS,
					2 => self::STATUS_HAVE_ALL_PACKS,
					3 => self::STATUS_COMPLETED,
					default => self::STATUS_REFUSED
				}
			};
			if($this->status === self::STATUS_SEND_PACKS){
				$this->packIds = [];
				for($i = 0, $count = $this->getUnsignedVarInt(); $i < $count && $i < 128; ++$i){
					$this->packIds[] = $this->getString();
				}
			}
		}else{
			$this->status = $this->getByte();
			$entryCount = $this->getLShort();
			if($entryCount > 128){
				throw new UnexpectedValueException("Too many entry count in resource pack response: " . $entryCount);
			}
			while($entryCount-- > 0){
				$this->packIds[] = $this->getString();
			}
		}
	}

	protected function encodePayload(){
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_2225){
			$ordinal = match($this->status){
				self::STATUS_REFUSED => 0,
				self::STATUS_SEND_PACKS => 1,
				self::STATUS_HAVE_ALL_PACKS => 2,
				self::STATUS_COMPLETED => 3,
				default => 0
			};
			$innerType = match($this->status){
				self::STATUS_REFUSED => "cancel",
				self::STATUS_SEND_PACKS => "downloading",
				self::STATUS_HAVE_ALL_PACKS => "downloadingfinished",
				self::STATUS_COMPLETED => "resourcepackstackfinished",
				default => "cancel"
			};
			$this->putUnsignedVarInt($ordinal);
			$this->putString($innerType);
			if($this->status === self::STATUS_SEND_PACKS){
				$this->putUnsignedVarInt(count($this->packIds));
				foreach($this->packIds as $id){
					$this->putString($id);
				}
			}
		}else{
			$this->putByte($this->status);
			$this->putLShort(count($this->packIds));
			foreach($this->packIds as $id){
				$this->putString($id);
			}
		}
	}

	public function mustBeDecoded() : bool{
		return true;
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleResourcePackClientResponse($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
