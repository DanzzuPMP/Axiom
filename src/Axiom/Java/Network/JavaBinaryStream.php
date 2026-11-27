<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace Axiom\Java\Network;

use pocketmine\nbt\BigEndianNBTStream;
use pocketmine\nbt\NBT;
use pocketmine\nbt\ReaderTracker;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\NamedTag;
use pocketmine\nbt\tag\StringTag;
use RuntimeException;
use function chr;
use function count;
use function max;
use function min;
use function ord;
use function pack;
use function round;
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

	public function readSignedByte() : int{
		$v = $this->readByte();
		return $v >= 0x80 ? $v - 0x100 : $v;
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

	public function readShort() : int{
		$v = $this->readUShort();
		return $v >= 0x8000 ? $v - 0x10000 : $v;
	}

	public function writeUShort(int $v) : void{
		$this->buffer .= pack("n", $v & 0xffff);
	}

	public function writeShort(int $v) : void{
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

	public function readFloat() : float{
		return unpack("G", $this->readBytes(4))[1];
	}

	public function writeFloat(float $v) : void{
		$this->buffer .= pack("G", $v);
	}

	public function readDouble() : float{
		return unpack("E", $this->readBytes(8))[1];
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
	 * Decodes Java 64-bit packed block position into signed [x, y, z].
	 *
	 * @return array{0: int, 1: int, 2: int}
	 */
	public function readPosition() : array{
		$val = $this->readLong();
		$x = $val >> 38;
		$y = ($val << 52) >> 52;
		$z = ($val << 26) >> 38;
		return [$x, $y, $z];
	}

	public function writeVec3i16(float $vx, float $vy, float $vz) : void{
		$this->writeShort((int) max(-32768, min(32767, round($vx * 8000.0))));
		$this->writeShort((int) max(-32768, min(32767, round($vy * 8000.0))));
		$this->writeShort((int) max(-32768, min(32767, round($vz * 8000.0))));
	}

	public function writeBitSet(int $mask) : void{
		if($mask === 0){
			$this->writeVarInt(0);
			return;
		}
		$this->writeVarInt(1);
		$this->writeLong($mask);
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

	public function skipAnonymousNbt() : void{
		$tagType = $this->readByte();
		if($tagType === NBT::TAG_End){
			return;
		}
		$nbt = new BigEndianNBTStream();
		$nbt->buffer = substr($this->buffer, $this->offset);
		$tag = NBT::createTag($tagType);
		$tag->read($nbt, new ReaderTracker(64));
		$this->offset += $nbt->offset;
	}

	public function writeTextComponentNbt(string $text) : void{
		$tag = new CompoundTag("", [
			new StringTag("text", $text)
		]);
		$this->writeAnonymousNbt($tag);
	}

	/**
	 * Writes an anonymous CompoundTag containing a single TAG_Long_Array (type 12) entry.
	 *
	 * @param int[] $longs
	 */
	public function writeSingleLongArrayCompoundNbt(string $key, array $longs) : void{
		$this->writeByte(10);
		$this->writeByte(12);
		$this->writeShort(strlen($key));
		$this->writeBytes($key);
		$this->writeInt(count($longs));
		foreach($longs as $v){
			$this->writeLong($v);
		}
		$this->writeByte(0);
	}

	/**
	 * Writes a Java 1.21.4 network Slot with optional damage, custom display name, or potion component.
	 */
	public function writeJavaSlot(int $javaItemId, int $count, int $damage = 0, ?string $customName = null, ?int $potionId = null) : void{
		if($count <= 0 || $javaItemId <= 0){
			$this->writeVarInt(0);
			return;
		}
		$this->writeVarInt($count);
		$this->writeVarInt($javaItemId);

		$added = [];
		if($damage > 0){
			$added[] = [3, $damage];
		}
		if($customName !== null && $customName !== ""){
			$added[] = [5, $customName];
		}
		if($potionId !== null && $potionId >= 0){
			$added[] = [41, $potionId];
		}

		$this->writeVarInt(count($added));
		$this->writeVarInt(0);
		foreach($added as [$compType, $compVal]){
			$this->writeVarInt($compType);
			if($compType === 3){
				$this->writeVarInt((int) $compVal);
			}elseif($compType === 5){
				$this->writeTextComponentNbt((string) $compVal);
			}elseif($compType === 41){
				$this->writeBool(true);
				$this->writeVarInt((int) $compVal);
				$this->writeBool(false);
				$this->writeVarInt(0);
				$this->writeBool(false);
			}
		}
	}

	/**
	 * Reads a Java 1.21.4 Slot payload and extracts basic item ID, count, damage, and potion registry ID.
	 *
	 * @return array{count: int, itemId: int, damage: int, potionId: int}
	 */
	public function readJavaSlot() : array{
		$count = $this->readVarInt();
		if($count <= 0){
			return ["count" => 0, "itemId" => 0, "damage" => 0, "potionId" => -1];
		}
		$itemId = $this->readVarInt();
		$addedCount = $this->readVarInt();
		$removedCount = $this->readVarInt();
		$damage = 0;
		$potionId = -1;

		for($i = 0; $i < $addedCount; $i++){
			$compType = $this->readVarInt();
			if($compType === 0 || $compType === 5 || $compType === 6 || $compType === 20 || $compType === 37 || $compType === 46 || $compType === 47 || $compType === 48 || $compType === 49 || $compType === 53 || $compType === 65 || $compType === 66){
				$this->skipAnonymousNbt();
			}elseif($compType === 1 || $compType === 2 || $compType === 9 || $compType === 17 || $compType === 27 || $compType === 36 || $compType === 38 || $compType === 51 || $compType === 60){
				$this->readVarInt();
			}elseif($compType === 3){
				$damage = $this->readVarInt();
			}elseif($compType === 4 || $compType === 19 || $compType === 28){
				$this->readBool();
			}elseif($compType === 15 || $compType === 16 || $compType === 18 || $compType === 30){
				// Empty void components carry no payload bytes.
			}elseif($compType === 35){
				$this->readInt();
			}elseif($compType === 7 || $compType === 25 || $compType === 31 || $compType === 50 || $compType === 58){
				$this->readString(32767);
			}elseif($compType === 23){
				$this->readJavaSlot();
			}elseif($compType === 39 || $compType === 40 || $compType === 62){
				$slotCnt = $this->readVarInt();
				for($s = 0; $s < $slotCnt; $s++){
					$this->readJavaSlot();
				}
			}elseif($compType === 10 || $compType === 33){
				$eCnt = $this->readVarInt();
				for($e = 0; $e < $eCnt; $e++){
					$this->readVarInt();
					$this->readVarInt();
				}
				$this->readBool();
			}elseif($compType === 34){
				$this->readInt();
				$this->readBool();
			}elseif($compType === 41){
				if($this->readBool()){
					$potionId = $this->readVarInt();
				}
				if($this->readBool()){
					$this->readInt();
				}
				$efCnt = $this->readVarInt();
				for($e = 0; $e < $efCnt; $e++){
					$this->readVarInt();
					$this->readVarInt();
					$this->readVarInt();
					$this->readBool();
					$this->readBool();
					$this->readBool();
					while($this->readBool()){
						$this->readVarInt();
						$this->readVarInt();
						$this->readBool();
						$this->readBool();
						$this->readBool();
					}
				}
				if($this->readBool()){
					$this->readString(32767);
				}
			}else{
				throw new RuntimeException("Unsupported Java Slot component type: " . $compType);
			}
		}

		for($r = 0; $r < $removedCount; $r++){
			$this->readVarInt();
		}

		return ["count" => $count, "itemId" => $itemId, "damage" => $damage, "potionId" => $potionId];
	}
}
