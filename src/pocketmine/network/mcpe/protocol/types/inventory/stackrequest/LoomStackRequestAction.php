<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol\types\inventory\stackrequest;

use pocketmine\network\mcpe\NetworkBinaryStream;
use pocketmine\network\mcpe\protocol\ProtocolInfo;
use pocketmine\network\mcpe\protocol\types\GetTypeIdFromConstTrait;

final class LoomStackRequestAction extends ItemStackRequestAction{
	use GetTypeIdFromConstTrait;

	public const ID = ItemStackRequestActionType::CRAFTING_LOOM;

	public function __construct(
		private string $patternId,
		private int $repetitions = 1
	){}

	public function getPatternId() : string{ return $this->patternId; }

	public function getRepetitions() : int{ return $this->repetitions; }

	public static function read(NetworkBinaryStream $in) : self{
		if($in->getProtocol() >= ProtocolInfo::PROTOCOL_712){
			$repetitions = $in->getByte();
		}
		return new self($in->getString(), $repetitions ?? 1);
	}

	public function write(NetworkBinaryStream $out) : void{
		$out->putString($this->patternId);
    	if($out->getProtocol() >= ProtocolInfo::PROTOCOL_712){
	    	$out->putByte($this->repetitions);
	    }
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
