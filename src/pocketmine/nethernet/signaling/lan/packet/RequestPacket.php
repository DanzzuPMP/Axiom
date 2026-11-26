<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\nethernet\signaling\lan\packet;

use pmmp\encoding\ByteBufferWriter;

final class RequestPacket extends Packet{

	public function getType() : PacketType{ return PacketType::REQUEST; }

	public function encodeBody(ByteBufferWriter $out) : void{}
}
