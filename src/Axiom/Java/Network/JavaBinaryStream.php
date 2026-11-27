<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace Axiom\Java\Network;

use pocketmine\nbt\BigEndianNBTStream;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\StringTag;
use RuntimeException;
use function chr;
use function ord;
use function pack;
use function strlen;
use function substr;
use function unpack;

final class JavaBinaryStream{

	private string $buffer;
	private int $offset = 0;

	public function __construct(string $buffer = ""){
		$this->buffer = $buffer;
	}

	public function getBuffer() : string{
		return $this->buffer;
	}

	public function getOffset() : int{
		return $this->offset;
	}

	public function remaining() : int{
		return strlen($this->buffer) - $this->offset;
	}

	public function readBytes(int $length) : string{
		if($length < 0 || $this->offset + $length > strlen($this->buffer)){
			throw new RuntimeException("Insufficient bytes remaining in Java stream");
		}
		if($length === 0){
			return "";
		}
		$out = substr($this->buffer, $this->offset, $length);
		$this->offset += $length;
		return $out;
	}

	public function writeBytes(string $bytes) : void{
		$this->buffer .= $bytes;
	}

	public function readByte() : int{
		return ord($this->readBytes(1));
	}

	public function writeByte(int $v) : void{
		$this->buffer .= chr($v & 0xff);
	}

	public function readBool() : bool{
		return $this->readByte() !== 0;
	}

	public function writeBool(bool $v) : void{
		$this->buffer .= $v ? "\x01" : "\x00";
	}

	public function readUShort() : int{
		return unpack("n", $this->readBytes(2))[1];
	}

	public function writeUShort(int $v) : void{
		$this->buffer .= pack("n", $v & 0xffff);
	}

	public function readInt() : int{
		$v = unpack("N", $this->readBytes(4))[1];
		return $v >= 0x80000000 ? $v - 0x100000000 : $v;
	}

	public function writeInt(int $v) : void{
		$this->buffer .= pack("N", $v & 0xffffffff);
	}

	public function readLong() : int{
		return unpack("J", $this->readBytes(8))[1];
	}

	public function writeLong(int $v) : void{
		$this->buffer .= pack("J", $v);
	}

	public function writeFloat(float $v) : void{
		$this->buffer .= pack("G", $v);
	}

	public function writeDouble(float $v) : void{
		$this->buffer .= pack("E", $v);
	}

	public function readVarInt() : int{
		$value = 0;
		$position = 0;
		while(true){
			$byte = $this->readByte();
			$value |= ($byte & 0x7f) << $position;
			if(($byte & 0x80) === 0){
				break;
			}
			$position += 7;
			if($position >= 32){
				throw new RuntimeException("Java VarInt exceeds 32 bits");
			}
		}
		if(($value & 0x80000000) !== 0){
			$value -= 0x100000000;
		}
		return $value;
	}

	public function writeVarInt(int $value) : void{
		$v = $value & 0xffffffff;
		while(true){
			if(($v & ~0x7f) === 0){
				$this->buffer .= chr($v);
				return;
			}
			$this->buffer .= chr(($v & 0x7f) | 0x80);
			$v >>= 7;
		}
	}

	public static function encodeVarInt(int $value) : string{
		$v = $value & 0xffffffff;
		$out = "";
		while(true){
			if(($v & ~0x7f) === 0){
				return $out . chr($v);
			}
			$out .= chr(($v & 0x7f) | 0x80);
			$v >>= 7;
		}
	}

	public function readString(int $maxLength = 32767) : string{
		$len = $this->readVarInt();
		if($len < 0 || $len > $maxLength * 4){
			throw new RuntimeException("Invalid Java string byte length: " . $len);
		}
		return $this->readBytes($len);
	}

	public function writeString(string $value) : void{
		$this->writeVarInt(strlen($value));
		$this->buffer .= $value;
	}

	public function readUuidBinary() : string{
		return $this->readBytes(16);
	}

	public function writeUuidBinary(string $raw16) : void{
		if(strlen($raw16) !== 16){
			throw new RuntimeException("Expected 16-byte binary UUID");
		}
		$this->buffer .= $raw16;
	}

	public function writePosition(int $x, int $y, int $z) : void{
		$encoded = (($x & 0x3ffffff) << 38) | (($z & 0x3ffffff) << 12) | ($y & 0xfff);
		$this->writeLong($encoded);
	}

	/**
	 * Writes Java 1.20.2+ network NBT where the root TAG_Compound omits the root name string.
	 */
	public function writeAnonymousNbt(CompoundTag $tag) : void{
		$nbt = new BigEndianNBTStream();
		$nbt->buffer .= chr($tag->getType());
		$tag->write($nbt);
		$this->buffer .= $nbt->buffer;
	}

	public function writeTextComponentNbt(string $text) : void{
		$tag = new CompoundTag("", [
			new StringTag("text", $text)
		]);
		$this->writeAnonymousNbt($tag);
	}
}
