<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol\types\inventory\stackrequest;

use pocketmine\network\mcpe\NetworkBinaryStream;
use pocketmine\network\mcpe\protocol\types\GetTypeIdFromConstTrait;

final class LabTableCombineStackRequestAction extends ItemStackRequestAction{
	use GetTypeIdFromConstTrait;

	public const ID = ItemStackRequestActionType::LAB_TABLE_COMBINE;

	public static function read(NetworkBinaryStream $in) : self{
		return new self;
	}

	public function write(NetworkBinaryStream $out) : void{
		
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
