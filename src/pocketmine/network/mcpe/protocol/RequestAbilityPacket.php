<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use InvalidArgumentException;
use LogicException;
use pocketmine\network\mcpe\NetworkSession;
use function is_bool;
use function is_float;

class RequestAbilityPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::REQUEST_ABILITY_PACKET;

	private const VALUE_TYPE_BOOL = 1;
	private const VALUE_TYPE_FLOAT = 2;

	public const ABILITY_FLYING = 9;
	public const ABILITY_NOCLIP = 17;

	private int $abilityId;
	private float|bool $abilityValue;

	public static function create(int $abilityId, float|bool $abilityValue) : self{
		$result = new self;
		$result->abilityId = $abilityId;
		$result->abilityValue = $abilityValue;
		return $result;
	}

	public function getAbilityId() : int{ return $this->abilityId; }

	public function getAbilityValue() : float|bool{ return $this->abilityValue; }

	protected function decodePayload(){
		$this->abilityId = $this->getVarInt();

		$valueType = $this->getByte();

		
		
		$boolValue = $this->getBool();
		$floatValue = $this->getLFloat();

		$this->abilityValue = match($valueType){
			self::VALUE_TYPE_BOOL => $boolValue,
			self::VALUE_TYPE_FLOAT => $floatValue,
			default => throw new InvalidArgumentException("Unknown ability value type $valueType")
		};
	}

	protected function encodePayload(){
		$this->putVarInt($this->abilityId);

		[$valueType, $boolValue, $floatValue] = match(true){
			is_bool($this->abilityValue) => [self::VALUE_TYPE_BOOL, $this->abilityValue, 0.0],
			is_float($this->abilityValue) => [self::VALUE_TYPE_FLOAT, false, $this->abilityValue],
			default => throw new LogicException("Unreachable")
		};
		$this->putByte($valueType);
		$this->putBool($boolValue);
		$this->putLFloat($floatValue);
	}

	public function mustBeDecoded() : bool{
		return true;
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleRequestAbility($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
