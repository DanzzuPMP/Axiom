<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;
use function count;

class DeathInfoPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::DEATH_INFO_PACKET;

	private string $messageTranslationKey;
	private array $messageParameters;

	public static function create(string $messageTranslationKey, array $messageParameters) : self{
		$result = new self;
		$result->messageTranslationKey = $messageTranslationKey;
		$result->messageParameters = $messageParameters;
		return $result;
	}

	public function getMessageTranslationKey() : string{ return $this->messageTranslationKey; }

	public function getMessageParameters() : array{ return $this->messageParameters; }

	protected function decodePayload(){
		$this->messageTranslationKey = $this->getString();

		$this->messageParameters = [];
		for($i = 0, $len = $this->getUnsignedVarInt(); $i < $len; $i++){
			$this->messageParameters[] = $this->getString();
		}
	}

	protected function encodePayload(){
		$this->putString($this->messageTranslationKey);

		$this->putUnsignedVarInt(count($this->messageParameters));
		foreach($this->messageParameters as $parameter){
			$this->putString($parameter);
		}
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleDeathInfo($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
