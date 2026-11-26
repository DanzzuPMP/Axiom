<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol\types\inventory\stackrequest;

use pocketmine\network\mcpe\NetworkBinaryStream;
use pocketmine\network\mcpe\protocol\types\GetTypeIdFromConstTrait;

final class CraftRecipeOptionalStackRequestAction extends ItemStackRequestAction{
	use GetTypeIdFromConstTrait;

	public const ID = ItemStackRequestActionType::CRAFTING_RECIPE_OPTIONAL;

	private $recipeId;
	private $filterStringIndex;

	public function __construct(int $type, int $filterStringIndex){
		$this->recipeId = $type;
		$this->filterStringIndex = $filterStringIndex;
	}

	public function getRecipeId() : int{ return $this->recipeId; }

	public function getFilterStringIndex() : int{ return $this->filterStringIndex; }

	public static function read(NetworkBinaryStream $in) : self{
		$recipeId = $in->readRecipeNetId();
		$filterStringIndex = $in->getLInt();
		return new self($recipeId, $filterStringIndex);
	}

	public function write(NetworkBinaryStream $out) : void{
		$out->writeRecipeNetId($this->recipeId);
		$out->putLInt($this->filterStringIndex);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
