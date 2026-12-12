<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;

class PlaySoundPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::PLAY_SOUND_PACKET;

	public $soundName;
	public $x;
	public $y;
	public $z;
	public $volume;
	public $pitch;
	public $loopCount = 0;
	public $bypassListenerRangeCheck = false;
	public $serverSoundHandle = null;
	public $playbackPositionSeconds = null;

	protected function decodePayload(){
		$this->soundName = $this->getString();
		$this->getBlockPosition($this->x, $this->y, $this->z);
		$this->x /= 8;
		$this->y /= 8;
		$this->z /= 8;
		$this->volume = $this->getLFloat();
		$this->pitch = $this->getLFloat();
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_2193){
			$this->loopCount = $this->getVarInt();
			$this->bypassListenerRangeCheck = $this->getBool();
			$this->serverSoundHandle = $this->getBool() ? $this->getLLong() : null;
			$this->playbackPositionSeconds = $this->getBool() ? $this->getLFloat() : null;
			if($this->getProtocol() >= ProtocolInfo::PROTOCOL_2259){
				if($this->getBool()){
					$this->getLFloat(); // startDelaySeconds
				}
				if($this->getBool()){
					$this->getEntityRuntimeId(); // attachOptions.entityRuntimeId
				}
			}
		}
	}

	protected function encodePayload(){
		$this->putString($this->soundName);
		$this->putBlockPosition((int) ($this->x * 8), (int) ($this->y * 8), (int) ($this->z * 8));
        $this->putLFloat($this->volume);
        $this->putLFloat($this->pitch);
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_2193){
			$this->putVarInt($this->loopCount ?? 0);
			$this->putBool($this->bypassListenerRangeCheck ?? false);
			$this->putBool($this->serverSoundHandle !== null);
			if($this->serverSoundHandle !== null){
				$this->putLLong($this->serverSoundHandle);
			}
			$this->putBool($this->playbackPositionSeconds !== null);
			if($this->playbackPositionSeconds !== null){
				$this->putLFloat($this->playbackPositionSeconds);
			}
			if($this->getProtocol() >= ProtocolInfo::PROTOCOL_2259){
				$this->putBool(false); // startDelaySeconds
				$this->putBool(false); // attachOptions
			}
		}
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handlePlaySound($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
