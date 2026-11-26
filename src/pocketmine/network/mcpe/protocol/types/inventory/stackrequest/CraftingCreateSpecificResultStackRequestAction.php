<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol\types\inventory\stackrequest;

use pocketmine\network\mcpe\NetworkBinaryStream;
use pocketmine\network\mcpe\protocol\types\GetTypeIdFromConstTrait;

final class CraftingCreateSpecificResultStackRequestAction extends ItemStackRequestAction{
	use GetTypeIdFromConstTrait;

	public const ID = ItemStackRequestActionType::CRAFTING_CREATE_SPECIFIC_RESULT;

	private $resultIndex;

	public function __construct(int $resultIndex){
		$this->resultIndex = $resultIndex;
	}

	public function getResultIndex() : int{ return $this->resultIndex; }

	public static function read(NetworkBinaryStream $in) : self{
		$slot = $in->getByte();
		return new self($slot);
	}

	public function write(NetworkBinaryStream $out) : void{
		$out->putByte($this->resultIndex);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
