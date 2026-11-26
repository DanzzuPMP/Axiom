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

final class CraftRecipeStackRequestAction extends ItemStackRequestAction{
	use GetTypeIdFromConstTrait;

	public const ID = ItemStackRequestActionType::CRAFTING_RECIPE;

	private $recipeId;
	private $repetitions;

	final public function __construct(int $recipeId, int $repetitions){
		$this->recipeId = $recipeId;
		$this->repetitions = $repetitions;
	}

	public function getRecipeId() : int{ return $this->recipeId; }

    public function getRepetitions() : int{ return $this->repetitions; }

	public static function read(NetworkBinaryStream $in) : self{
		$recipeId = $in->readRecipeNetId();
		if($in->getProtocol() >= ProtocolInfo::PROTOCOL_712){
			$repetitions = $in->getByte();
		}
		return new self($recipeId, $repetitions ?? 0);
	}

	public function write(NetworkBinaryStream $out) : void{
		$out->writeRecipeNetId($this->recipeId);
		if($out->getProtocol() >= ProtocolInfo::PROTOCOL_712){
			$out->putByte($this->repetitions);
		}
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
