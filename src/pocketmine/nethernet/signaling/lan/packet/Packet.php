<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\nethernet\signaling\lan\packet;

use pmmp\encoding\ByteBufferWriter;

abstract class Packet{

	public function __construct(
		public readonly int $senderId
	){}

	abstract public function getType() : PacketType;

	abstract public function encodeBody(ByteBufferWriter $out) : void;
}
