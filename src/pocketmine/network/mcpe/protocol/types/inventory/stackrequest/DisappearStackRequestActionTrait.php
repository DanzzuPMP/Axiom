<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol\types\inventory\stackrequest;

use pocketmine\network\mcpe\NetworkBinaryStream;

trait DisappearStackRequestActionTrait{
	private $count;
	private $source;

	final public function __construct(int $count, ItemStackRequestSlotInfo $source){
		$this->count = $count;
		$this->source = $source;
	}

	final public function getCount() : int{ return $this->count; }

	final public function getSource() : ItemStackRequestSlotInfo{ return $this->source; }

	public static function read(NetworkBinaryStream $in) : self{
		$count = $in->getByte();
		$source = ItemStackRequestSlotInfo::read($in);
		return new self($count, $source);
	}

	public function write(NetworkBinaryStream $out) : void{
		$out->putByte($this->count);
		$this->source->write($out);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
