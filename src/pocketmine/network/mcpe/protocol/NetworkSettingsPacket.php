<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;
use pocketmine\network\mcpe\protocol\types\CompressionAlgorithm;
use function pack;
use function unpack;

class NetworkSettingsPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::NETWORK_SETTINGS_PACKET;

	public const COMPRESS_NOTHING = 0;
	public const COMPRESS_EVERYTHING = 1;

	private $compressionThreshold;
	private $compressionAlgorithm;
	private $enableClientThrottling;
	private $clientThrottleThreshold;
	private $clientThrottleScalar;
	private int $sctpRecoveryProfile = 0;

	public static function create(int $compressionThreshold, int $compressionAlgorithm, bool $enableClientThrottling, int $clientThrottleThreshold, float $clientThrottleScalar, int $sctpRecoveryProfile = 0) : self{
		$result = new self;
		$result->compressionThreshold = $compressionThreshold;
		$result->compressionAlgorithm = $compressionAlgorithm;
		$result->enableClientThrottling = $enableClientThrottling;
		$result->clientThrottleThreshold = $clientThrottleThreshold;
		$result->clientThrottleScalar = $clientThrottleScalar;
		$result->sctpRecoveryProfile = $sctpRecoveryProfile;
		return $result;
	}

	public function canBeSentBeforeLogin() : bool{
		return true;
	}

	public function getCompressionThreshold() : int{
		return $this->compressionThreshold;
	}

	public function getCompressionAlgorithm() : int{ return $this->compressionAlgorithm; }

	public function isEnableClientThrottling() : bool{ return $this->enableClientThrottling; }

	public function getClientThrottleThreshold() : int{ return $this->clientThrottleThreshold; }

	public function getClientThrottleScalar() : float{ return $this->clientThrottleScalar; }

	protected function decodePayload() : void{
		$this->compressionThreshold = $this->getLShort();
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_553){
	    	$this->compressionAlgorithm = $this->getLShort();
	    	$this->enableClientThrottling = $this->getBool();
	    	$this->clientThrottleThreshold = $this->getByte();
	    	$this->clientThrottleScalar = $this->getLFloat();
			if($this->getProtocol() >= ProtocolInfo::PROTOCOL_2259){
				$this->sctpRecoveryProfile = $this->getByte();
			}
		}
	}

	protected function encodePayload() : void{
        $this->putLShort($this->compressionThreshold);
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_553){
	    	$this->putLShort($this->compressionAlgorithm);
	    	$this->putBool($this->enableClientThrottling);
	    	$this->putByte($this->clientThrottleThreshold);
	    	$this->putLFloat($this->clientThrottleScalar);
			if($this->getProtocol() >= ProtocolInfo::PROTOCOL_2259){
				$this->putByte($this->sctpRecoveryProfile);
			}
		}
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleNetworkSettings($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
