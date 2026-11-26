<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\nethernet\signaling\lan\packet;

use pmmp\encoding\ByteBufferReader;
use pmmp\encoding\ByteBufferWriter;
use pmmp\encoding\DataDecodeException;
use pmmp\encoding\LE;
use function strlen;

final class MessagePacket extends Packet{

	private const MAX_DATA_LENGTH = 65535;

	public function __construct(
		int $senderId,
		public readonly int $recipientId,
		public readonly string $data
	){
		parent::__construct($senderId);
	}

	public function getType() : PacketType{ return PacketType::MESSAGE; }

	public static function decodeBody(int $senderId, ByteBufferReader $in) : self{
		$recipientId = LE::readUnsignedLong($in);

		$length = LE::readUnsignedInt($in);
		if($length > self::MAX_DATA_LENGTH){
			throw new DiscoveryException("Message of $length bytes is larger than a datagram can carry");
		}

		
		return new self($senderId, $recipientId, $in->readByteArray($length) . $in->readByteArray($in->getUnreadLength()));
	}

	public function encodeBody(ByteBufferWriter $out) : void{
		LE::writeUnsignedLong($out, $this->recipientId);
		LE::writeUnsignedInt($out, strlen($this->data));
		$out->writeByteArray($this->data);
	}
}
