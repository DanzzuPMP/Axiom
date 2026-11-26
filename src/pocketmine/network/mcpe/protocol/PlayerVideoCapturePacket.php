<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;
use LogicException;

class PlayerVideoCapturePacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::PLAYER_VIDEO_CAPTURE_PACKET;

	private bool $recording;
	private ?int $frameRate;
	private ?string $filePrefix;

	private static function create(bool $recording, ?int $frameRate, ?string $filePrefix) : self{
		$result = new self;
		$result->recording = $recording;
		$result->frameRate = $frameRate;
		$result->filePrefix = $filePrefix;
		return $result;
	}

	public static function createStartRecording(int $frameRate, string $filePrefix) : self{
		return self::create(true, $frameRate, $filePrefix);
	}

	public static function createStopRecording() : self{
		return self::create(false, null, null);
	}

	public function isRecording() : bool{ return $this->recording; }

	public function getFrameRate() : ?int{ return $this->frameRate; }

	public function getFilePrefix() : ?string{ return $this->filePrefix; }

	protected function decodePayload() : void{
		$this->recording = $this->getBool();
		if($this->recording){
			$this->frameRate = $this->getLInt();
			$this->filePrefix = $this->getString();
		}
	}

	protected function encodePayload() : void{
		$this->putBool($this->recording);
		if($this->recording){
			if($this->frameRate === null){ 
				throw new LogicException("PlayerUpdateEntityOverridesPacket with recording=true require a frame rate to be provided");
			}

			if($this->filePrefix === null){ 
				throw new LogicException("PlayerUpdateEntityOverridesPacket with recording=true require a file prefix to be provided");
			}

			$this->putLInt($this->frameRate);
			$this->putString($this->filePrefix);
		}
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handlePlayerVideoCapturePacket($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
