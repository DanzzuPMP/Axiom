<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol\types\inventory\stackresponse;

use pocketmine\network\mcpe\NetworkBinaryStream;
use pocketmine\network\mcpe\protocol\types\inventory\FullContainerName;
use function count;

final class ItemStackResponseContainerInfo{

	private $containerName;
	private $slots;

	public function __construct(FullContainerName $containerName, array $slots){
		$this->containerName = $containerName;
		$this->slots = $slots;
	}

	public function getContainerName() : FullContainerName{ return $this->containerName; }

	public function getSlots() : array{ return $this->slots; }

	public static function read(NetworkBinaryStream $in) : self{
		$containerName = FullContainerName::read($in);
		$slots = [];
		for($i = 0, $len = $in->getUnsignedVarInt(); $i < $len; ++$i){
			$slots[] = ItemStackResponseSlotInfo::read($in);
		}
		return new self($containerName, $slots);
	}

	public function write(NetworkBinaryStream $out) : void{
		$this->containerName->write($out);
		$out->putUnsignedVarInt(count($this->slots));
		foreach($this->slots as $slot){
			$slot->write($out);
		}
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
