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
use function count;

final class CraftRecipeAutoStackRequestAction extends ItemStackRequestAction{
	use GetTypeIdFromConstTrait;

	public const ID = ItemStackRequestActionType::CRAFTING_RECIPE_AUTO;

	private $recipeId;
	private $repetitions;
	private $repetitions2;
	private $ingredients;

	final public function __construct(int $recipeId, int $repetitions, int $repetitions2, array $ingredients){
		$this->recipeId = $recipeId;
		$this->repetitions = $repetitions;
		$this->repetitions2 = $repetitions2;
		$this->ingredients = $ingredients;
	}

	public function getRecipeId() : int{ return $this->recipeId; }

	public function getRepetitions() : int{ return $this->repetitions; }

	public function getRepetitions2() : int{ return $this->repetitions2; }

	public function getIngredients() : array{ return $this->ingredients; }

	public static function read(NetworkBinaryStream $in) : self{
		$recipeId = $in->readRecipeNetId();
		$repetitions = $in->getByte();
	    if($in->getProtocol() >= ProtocolInfo::PROTOCOL_557){
			if($in->getProtocol() >= ProtocolInfo::PROTOCOL_712){
			    $repetitions2 = $in->getByte(); 
			}
	    	$ingredients = [];
	        for($i = 0, $count = $in->getByte(); $i < $count; ++$i){
	        	$ingredients[] = $in->getRecipeIngredient();
			}
		}
		return new self($recipeId, $repetitions, $repetitions2 ?? $repetitions, $ingredients ?? []);
	}

	public function write(NetworkBinaryStream $out) : void{
		$out->writeRecipeNetId($this->recipeId);
		$out->putByte($this->repetitions);
		if($out->getProtocol() >= ProtocolInfo::PROTOCOL_557){
	    	if($out->getProtocol() >= ProtocolInfo::PROTOCOL_712){
		    	$out->putByte($this->repetitions2);
	    	}
	    	$out->putByte(count($this->ingredients));
		    foreach($this->ingredients as $ingredient){
			    $out->putRecipeIngredient($ingredient);
		    }
	    }
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
