<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol\types\inventory;

use pocketmine\network\mcpe\NetworkBinaryStream;
use pocketmine\network\mcpe\protocol\InventoryTransactionPacket;
use pocketmine\network\mcpe\protocol\types\GetTypeIdFromConstTrait;
use UnexpectedValueException;
use function count;

class MismatchTransactionData extends TransactionData{
	use GetTypeIdFromConstTrait;

	public const ID = InventoryTransactionPacket::TYPE_MISMATCH;

	protected function decodeData(NetworkBinaryStream $stream) : void{
		if(count($this->actions) > 0){
			throw new UnexpectedValueException("Mismatch transaction type should not have any actions associated with it, but got " . count($this->actions));
		}
	}

	protected function encodeData(NetworkBinaryStream $stream) : void{

	}

	public static function new() : self{
		return new self; 
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
