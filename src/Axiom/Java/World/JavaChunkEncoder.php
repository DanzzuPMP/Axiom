<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace Axiom\Java\World;

use Axiom\Java\Network\JavaBinaryStream;
use Axiom\Java\Protocol\JavaProtocol;
use Axiom\Java\Registry\JavaMappings;
use pocketmine\level\format\Chunk;
use function ceil;
use function chr;
use function count;
use function intdiv;
use function log;
use function max;
use function min;
use function ord;
use function str_repeat;
use function strlen;

final class JavaChunkEncoder{

	private const SECTION_COUNT = 16;

	/**
	 * Captures lightweight raw chunk data on the main thread for async Java 1.21.4 encoding.
	 *
	 * @return array<string, mixed>
	 */
	public static function snapshotChunk(Chunk $chunk) : array{
		$sections = [];
		for($sy = 0; $sy < self::SECTION_COUNT; $sy++){
			$sub = $chunk->getSubChunk($sy, false);
			if($sub->isEmpty(false)){
				$sections[$sy] = [
					"empty" => true,
					"skyLight" => $sub->getBlockSkyLightArray(),
					"blockLight" => $sub->getBlockLightArray()
				];
				continue;
			}

			$blocks = [];
			for($y = 0; $y < 16; $y++){
				for($z = 0; $z < 16; $z++){
					for($x = 0; $x < 16; $x++){
						$blocks[] = $sub->getFullBlock($x, $y, $z);
					}
				}
			}
			$sections[$sy] = [
				"empty" => false,
				"blocks" => $blocks,
				"skyLight" => $sub->getBlockSkyLightArray(),
				"blockLight" => $sub->getBlockLightArray()
			];
		}

		$heights = [];
		for($z = 0; $z < 16; $z++){
			for($x = 0; $x < 16; $x++){
				$heights[] = max(0, min(256, $chunk->getHighestBlockAt($x, $z) + 1));
			}
		}

		$biomes = $chunk->getBiomeIdArray();
		$centerBiome = $biomes !== "" ? ord($biomes[0]) : 1;

		return [
			"x" => $chunk->getX(),
			"z" => $chunk->getZ(),
			"sections" => $sections,
			"heights" => $heights,
			"biomeId" => $centerBiome
		];
	}

	/**
	 * Encodes a captured chunk snapshot into a Java map_chunk payload for the target protocol.
	 *
	 * @param array<string, mixed> $snapshot
	 */
	public static function encodeMapChunkPayload(array $snapshot, int $protocol = JavaProtocol::PROTOCOL_1_21_4) : string{
		$x = (int) $snapshot["x"];
		$z = (int) $snapshot["z"];
		$javaBiomeId = JavaMappings::biomeToJavaId($protocol, (int) $snapshot["biomeId"]);
		$is26 = $protocol >= JavaProtocol::PROTOCOL_26_1;

		$sectionStream = new JavaBinaryStream();
		$skyLightMask = 0;
		$blockLightMask = 0;
		$emptySkyLightMask = 0;
		$emptyBlockLightMask = 0;
		$skyLightArrays = [];
		$blockLightArrays = [];

		// Section -1 (bit 0) and Section 16 (bit 17) carry no light data.
		$emptySkyLightMask |= (1 << 0) | (1 << 17);
		$emptyBlockLightMask |= (1 << 0) | (1 << 17);

		for($sy = 0; $sy < self::SECTION_COUNT; $sy++){
			$sec = $snapshot["sections"][$sy];
			if($sec["empty"]){
				$sectionStream->writeShort(0);
				if($is26){
					$sectionStream->writeShort(0);
				}
				$sectionStream->writeByte(0);
				$sectionStream->writeVarInt(0);
				if(!$is26){
					$sectionStream->writeVarInt(0);
				}
			}else{
				self::writeBlockSection($sectionStream, $sec["blocks"], $protocol);
			}

			// Single-valued biome container (1.21.4 appends dataArrayLen=0; 26.x omits length on single-value palettes).
			$sectionStream->writeByte(0);
			$sectionStream->writeVarInt($javaBiomeId);
			if(!$is26){
				$sectionStream->writeVarInt(0);
			}

			$bitIndex = $sy + 1;
			$rawSky = (string) $sec["skyLight"];
			$rawBlock = (string) $sec["blockLight"];
			static $zeroLight = null;
			if($zeroLight === null){
				$zeroLight = str_repeat("\x00", 2048);
			}

			if(strlen($rawSky) === 2048 && $rawSky !== $zeroLight){
				$skyLightMask |= (1 << $bitIndex);
				$skyLightArrays[] = self::reorderNibbleXzyToYzx($rawSky);
			}else{
				$emptySkyLightMask |= (1 << $bitIndex);
			}

			if(strlen($rawBlock) === 2048 && $rawBlock !== $zeroLight){
				$blockLightMask |= (1 << $bitIndex);
				$blockLightArrays[] = self::reorderNibbleXzyToYzx($rawBlock);
			}else{
				$emptyBlockLightMask |= (1 << $bitIndex);
			}
		}

		$out = new JavaBinaryStream();
		$out->writeInt($x);
		$out->writeInt($z);

		$heightLongs = self::packHeightmapLongs($snapshot["heights"]);
		if($is26){
			// Length-prefixed Heightmap array: [MOTION_BLOCKING (id=4) => packed 9-bit longs]
			$out->writeVarInt(1);
			$out->writeVarInt(4);
			$out->writeVarInt(count($heightLongs));
			foreach($heightLongs as $hl){
				$out->writeLong($hl);
			}
		}else{
			$out->writeSingleLongArrayCompoundNbt("MOTION_BLOCKING", $heightLongs);
		}

		$chunkBytes = $sectionStream->getBuffer();
		$out->writeVarInt(strlen($chunkBytes));
		$out->writeBytes($chunkBytes);

		$out->writeVarInt(0);

		$out->writeBitSet($skyLightMask);
		$out->writeBitSet($blockLightMask);
		$out->writeBitSet($emptySkyLightMask);
		$out->writeBitSet($emptyBlockLightMask);

		$out->writeVarInt(count($skyLightArrays));
		foreach($skyLightArrays as $arr){
			$out->writeVarInt(2048);
			$out->writeBytes($arr);
		}

		$out->writeVarInt(count($blockLightArrays));
		foreach($blockLightArrays as $arr){
			$out->writeVarInt(2048);
			$out->writeBytes($arr);
		}

		return $out->getBuffer();
	}

	/**
	 * @param int[] $legacyFullBlocks 4096 blocks ordered YZX
	 */
	private static function writeBlockSection(JavaBinaryStream $stream, array $legacyFullBlocks, int $protocol) : void{
		$is26 = $protocol >= JavaProtocol::PROTOCOL_26_1;
		$nonAirCount = 0;
		$fluidCount = 0;
		$states = [];
		$paletteIndex = [];
		$palette = [];

		foreach($legacyFullBlocks as $full){
			$lid = $full >> 4;
			$meta = $full & 0x0f;
			$jState = $lid === 0 ? 0 : JavaMappings::blockToJavaState($protocol, $lid, $meta);
			if($jState !== 0){
				$nonAirCount++;
				if($is26 && JavaMappings::isFluidState($protocol, $jState)){
					$fluidCount++;
				}
			}
			$states[] = $jState;
			if(!isset($paletteIndex[$jState])){
				$paletteIndex[$jState] = count($palette);
				$palette[] = $jState;
			}
		}

		$stream->writeShort($nonAirCount);
		if($is26){
			$stream->writeShort($fluidCount);
		}
		$unique = count($palette);

		if($unique === 1){
			$stream->writeByte(0);
			$stream->writeVarInt($palette[0]);
			if(!$is26){
				$stream->writeVarInt(0);
			}
			return;
		}

		$bits = max(4, (int) ceil(log($unique, 2)));
		if($bits > 8){
			// Direct global palette uses 15 bits (1.21.4..26.2) or 16 bits (26.3+, > 32768 block states).
			$bits = $protocol >= JavaProtocol::PROTOCOL_26_3 ? 16 : 15;
			$stream->writeByte($bits);
			$longs = self::packFixedBits($states, $bits);
			if(!$is26){
				$stream->writeVarInt(count($longs));
			}
			foreach($longs as $l){
				$stream->writeLong($l);
			}
			return;
		}

		$stream->writeByte($bits);
		$stream->writeVarInt($unique);
		foreach($palette as $pState){
			$stream->writeVarInt($pState);
		}

		$indices = [];
		foreach($states as $jState){
			$indices[] = $paletteIndex[$jState];
		}
		$longs = self::packFixedBits($indices, $bits);
		if(!$is26){
			$stream->writeVarInt(count($longs));
		}
		foreach($longs as $l){
			$stream->writeLong($l);
		}
	}

	/**
	 * Packs integers into 64-bit longs using Java 1.16+ non-spanning layout.
	 *
	 * @param int[] $values
	 * @return int[]
	 */
	private static function packFixedBits(array $values, int $bits) : array{
		$perLong = intdiv(64, $bits);
		$mask = (1 << $bits) - 1;
		$longs = [];
		$current = 0;
		$slot = 0;

		foreach($values as $val){
			$current |= (($val & $mask) << ($slot * $bits));
			$slot++;
			if($slot === $perLong){
				$longs[] = $current;
				$current = 0;
				$slot = 0;
			}
		}
		if($slot > 0){
			$longs[] = $current;
		}
		return $longs;
	}

	/**
	 * @param int[] $heights
	 * @return int[]
	 */
	private static function packHeightmapLongs(array $heights) : array{
		return self::packFixedBits($heights, 9);
	}

	/**
	 * Converts PocketMine XZY 2048-byte nibble array into Java YZX 2048-byte nibble array.
	 */
	private static function reorderNibbleXzyToYzx(string $xzy) : string{
		$out = str_repeat("\x00", 2048);
		for($y = 0; $y < 16; $y++){
			$yShift = $y >> 1;
			$yOdd = ($y & 1) !== 0;
			for($z = 0; $z < 16; $z++){
				$zSrc = $z << 3;
				for($x = 0; $x < 16; $x++){
					$srcIdx = ($x << 7) | $zSrc | $yShift;
					$srcByte = ord($xzy[$srcIdx]);
					$nibble = $yOdd ? (($srcByte >> 4) & 0x0f) : ($srcByte & 0x0f);

					$dstPos = ($y << 8) | ($z << 4) | $x;
					$dstByteIdx = $dstPos >> 1;
					if(($dstPos & 1) === 0){
						$out[$dstByteIdx] = chr(ord($out[$dstByteIdx]) | $nibble);
					}else{
						$out[$dstByteIdx] = chr(ord($out[$dstByteIdx]) | ($nibble << 4));
					}
				}
			}
		}
		return $out;
	}
}
