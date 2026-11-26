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

final class GrindstoneStackRequestAction extends ItemStackRequestAction{
	use GetTypeIdFromConstTrait;

	public const ID = ItemStackRequestActionType::CRAFTING_GRINDSTONE;

	public function __construct(
		private int $recipeId,
		private int $repairCost,
		private int $repetitions
	){}

	public function getRecipeId() : int{ return $this->recipeId; }

	public function getRepairCost() : int{ return $this->repairCost; }

    public function getRepetitions() : int{ return $this->repetitions; }

	public static function read(NetworkBinaryStream $in) : self{
		$recipeId = $in->readRecipeNetId();
		$repairCost = $in->getVarInt(); 
		if($in->getProtocol() >= ProtocolInfo::PROTOCOL_712){
			$repetitions = $in->getByte();
		}

		return new self($recipeId, $repairCost, $repetitions ?? 0);
	}

	public function write(NetworkBinaryStream $out) : void{
		$out->writeRecipeNetId($this->recipeId);
		$out->putVarInt($this->repairCost);
		if($out->getProtocol() >= ProtocolInfo::PROTOCOL_712){
			$out->putByte($this->repetitions);
		}
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
