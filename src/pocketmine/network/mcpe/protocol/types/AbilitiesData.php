<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol\types;

use pocketmine\network\mcpe\NetworkBinaryStream;
use function count;

final class AbilitiesData{
	public function __construct(
		private int $commandPermission,
		private int $playerPermission,
		private int $targetActorUniqueId, 
		private array $abilityLayers
	){}

	public function getCommandPermission() : int{ return $this->commandPermission; }

	public function getPlayerPermission() : int{ return $this->playerPermission; }

	public function getTargetActorUniqueId() : int{ return $this->targetActorUniqueId; }

	public function getAbilityLayers() : array{ return $this->abilityLayers; }

	public static function decode(NetworkBinaryStream $in) : self{
		$targetActorUniqueId = $in->getLLong(); 
		$playerPermission = $in->getByte();
		$commandPermission = $in->getByte();

		$abilityLayers = [];
		for($i = 0, $len = $in->getByte(); $i < $len; $i++){
			$abilityLayers[] = AbilitiesLayer::decode($in);
		}

		return new self($commandPermission, $playerPermission, $targetActorUniqueId, $abilityLayers);
	}

	public function encode(NetworkBinaryStream $out) : void{
		$out->putLLong($this->targetActorUniqueId);
		$out->putByte($this->playerPermission);
		$out->putByte($this->commandPermission);

		$out->putByte(count($this->abilityLayers));
		foreach($this->abilityLayers as $abilityLayer){
			$abilityLayer->encode($out);
		}
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
