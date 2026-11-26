<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol\types\inventory;

use pocketmine\network\mcpe\NetworkBinaryStream;
use UnexpectedValueException;
use function count;

final class InventoryTransactionChangedSlotsHack{

	private $containerId;
	private $changedSlotIndexes;

	public function __construct(int $containerId, array $changedSlotIndexes){
		$this->containerId = $containerId;
		$this->changedSlotIndexes = $changedSlotIndexes;
	}

	public function getContainerId() : int{ return $this->containerId; }

	public function getChangedSlotIndexes() : array{ return $this->changedSlotIndexes; }

	public static function read(NetworkBinaryStream $in) : self{
		$containerId = $in->getByte();
		$len = $in->getUnsignedVarInt();
		if($len >= 128){
			throw new UnexpectedValueException("Too many slots count in inventory transaction: " . $len);
		}
		$changedSlots = [];
		for($i = 0, $len; $i < $len; ++$i){
			$changedSlots[] = $in->getByte();
		}
		return new self($containerId, $changedSlots);
	}

	public function write(NetworkBinaryStream $out) : void{
		$out->putByte($this->containerId);
		$out->putUnsignedVarInt(count($this->changedSlotIndexes));
		foreach($this->changedSlotIndexes as $index){
			$out->putByte($index);
		}
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
