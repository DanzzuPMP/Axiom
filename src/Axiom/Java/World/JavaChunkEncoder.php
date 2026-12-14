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
use Axiom\Security\AntiCheatManager;
use pocketmine\block\BlockIds;
use pocketmine\level\format\Chunk;
use pocketmine\level\Level;
use pocketmine\nbt\tag\ByteTag;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\LongTag;
use pocketmine\network\mcpe\protocol\types\DimensionIds;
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
	public static function snapshotChunk(Chunk $chunk, ?Level $level = null) : array{
		$sections = [];
		$needsBorders = false;
		$sectionHasConnectable = [];
		$portalBlockEntities = [];
		for($sy = 0; $sy < self::SECTION_COUNT; $sy++){
			$sub = $chunk->getSubChunk($sy, false);
			if($sub->isEmpty(false)){
				$sections[$sy] = [
					"empty" => true,
					"skyLight" => $sub->getBlockSkyLightArray(),
					"blockLight" => $sub->getBlockLightArray()
				];
				$sectionHasConnectable[$sy] = false;
				continue;
			}

			$blocks = [];
			$hasConn = false;
			$obf = ($level !== null && $level->obfuscateChunks && $sy <= 8);
			$obfDim = $obf ? $level->getDimensionId() : DimensionIds::OVERWORLD;
			$obfMode = $obf ? AntiCheatManager::getAntiXrayMode() : 0;
			$coverId = $obfDim === DimensionIds::NETHER ? BlockIds::NETHERRACK : BlockIds::STONE;
			$cxBase = $chunk->getX() << 4;
			$czBase = $chunk->getZ() << 4;
			$wyBase = $sy << 4;
			for($y = 0; $y < 16; $y++){
				$wy = $wyBase + $y;
				for($z = 0; $z < 16; $z++){
					$wz = $czBase + $z;
					for($x = 0; $x < 16; $x++){
						$full = $sub->getFullBlock($x, $y, $z);
						$lid = $full >> 4;
						if($lid === BlockIds::END_PORTAL || $lid === BlockIds::END_GATEWAY){
							$portalBlockEntities[] = [
								"packedXZ" => (($x & 0x0f) << 4) | ($z & 0x0f),
								"y" => $wy,
								"type" => $lid === BlockIds::END_PORTAL ? 14 : 22,
								"gateway" => $lid === BlockIds::END_GATEWAY,
							];
						}
						if($lid === 85 || $lid === 101 || $lid === 102 || $lid === 113 || $lid === 139 || $lid === 160){
							$hasConn = true;
						}
						if($obf && $x > 0 && $x < 15 && $y > 0 && $y < 15 && $z > 0 && $z < 15){
							$isOre = isset(AntiCheatManager::HIDDEN_ORES[$lid]);
							$isCover = ($lid === $coverId);
							if($isOre || ($isCover && $obfMode >= 2)){
								if(
									isset(AntiCheatManager::OPAQUE_COVER_ROCKS[$sub->getBlockId($x - 1, $y, $z)]) &&
									isset(AntiCheatManager::OPAQUE_COVER_ROCKS[$sub->getBlockId($x + 1, $y, $z)]) &&
									isset(AntiCheatManager::OPAQUE_COVER_ROCKS[$sub->getBlockId($x, $y - 1, $z)]) &&
									isset(AntiCheatManager::OPAQUE_COVER_ROCKS[$sub->getBlockId($x, $y + 1, $z)]) &&
									isset(AntiCheatManager::OPAQUE_COVER_ROCKS[$sub->getBlockId($x, $y, $z - 1)]) &&
									isset(AntiCheatManager::OPAQUE_COVER_ROCKS[$sub->getBlockId($x, $y, $z + 1)])
								){
									if($isOre){
										$full = $coverId << 4;
									}elseif(((($cxBase + $x) * 73856093 ^ ($wy * 19349663) ^ ($wz * 83492791)) & 7) === 0){
										$decoy = AntiCheatManager::pickDecoyOre($cxBase + $x, $wy, $wz, $obfDim);
										if($decoy !== $coverId){
											$full = $decoy << 4;
										}
									}
								}
							}
						}
						$blocks[] = $full;
					}
				}
			}
			$sectionHasConnectable[$sy] = $hasConn;
			if($hasConn){
				$needsBorders = true;
			}
			$sections[$sy] = [
				"empty" => false,
				"blocks" => $blocks,
				"skyLight" => $sub->getBlockSkyLightArray(),
				"blockLight" => $sub->getBlockLightArray()
			];
		}

		// Capture adjacent chunk border strips only for sections that actually contain connectable blocks.
		$borders = [];
		if($needsBorders && $level !== null){
			$cx = $chunk->getX();
			$cz = $chunk->getZ();
			$cW = $level->getChunk($cx - 1, $cz, false);
			$cE = $level->getChunk($cx + 1, $cz, false);
			$cN = $level->getChunk($cx, $cz - 1, false);
			$cS = $level->getChunk($cx, $cz + 1, false);

			for($sy = 0; $sy < self::SECTION_COUNT; $sy++){
				if(!$sectionHasConnectable[$sy]){
					continue;
				}
				$edgeW = [];
				$edgeE = [];
				$edgeN = [];
				$edgeS = [];
				$sW = $cW !== null ? $cW->getSubChunk($sy, false) : null;
				$sE = $cE !== null ? $cE->getSubChunk($sy, false) : null;
				$sN = $cN !== null ? $cN->getSubChunk($sy, false) : null;
				$sS = $cS !== null ? $cS->getSubChunk($sy, false) : null;
				for($y = 0; $y < 16; $y++){
					for($i = 0; $i < 16; $i++){
						$idx = ($y << 4) | $i;
						$edgeW[$idx] = ($sW !== null && !$sW->isEmpty(false)) ? $sW->getFullBlock(15, $y, $i) : 0;
						$edgeE[$idx] = ($sE !== null && !$sE->isEmpty(false)) ? $sE->getFullBlock(0, $y, $i) : 0;
						$edgeN[$idx] = ($sN !== null && !$sN->isEmpty(false)) ? $sN->getFullBlock($i, $y, 15) : 0;
						$edgeS[$idx] = ($sS !== null && !$sS->isEmpty(false)) ? $sS->getFullBlock($i, $y, 0) : 0;
					}
				}
				$borders[$sy] = [
					"w" => $edgeW,
					"e" => $edgeE,
					"n" => $edgeN,
					"s" => $edgeS,
					"up" => self::captureAboveBottomSlice($chunk, $sy + 1)
				];
			}
		}

		$heights = [];
		for($z = 0; $z < 16; $z++){
			for($x = 0; $x < 16; $x++){
				$heights[] = max(0, min(256, $chunk->getHighestBlockAt($x, $z) + 1));
			}
		}

		$biomes = $chunk->getBiomeIdArray();
		$centerBiome = $biomes !== "" ? ord($biomes[0]) : 1;

		$blockEntities = $portalBlockEntities;
		foreach($chunk->getTiles() as $tile){
			$tx = (int) $tile->x;
			$ty = (int) $tile->y;
			$tz = (int) $tile->z;
			if($ty < 0 || $ty > 255){
				continue;
			}
			$beType = self::legacyBlockIdToJavaBlockEntityType($chunk->getBlockId($tx & 0x0f, $ty, $tz & 0x0f));
			if($beType === null){
				continue;
			}
			$blockEntities[] = [
				"packedXZ" => (($tx & 0x0f) << 4) | ($tz & 0x0f),
				"y" => $ty,
				"type" => $beType
			];
		}

		return [
			"x" => $chunk->getX(),
			"z" => $chunk->getZ(),
			"sections" => $sections,
			"borders" => $borders,
			"heights" => $heights,
			"biomeId" => $centerBiome,
			"blockEntities" => $blockEntities
		];
	}

	public static function legacyBlockIdToJavaBlockEntityType(int $lid) : ?int{
		return match($lid){
			BlockIds::FURNACE, BlockIds::BURNING_FURNACE => 0,
			BlockIds::CHEST => 1,
			BlockIds::TRAPPED_CHEST => 2,
			BlockIds::ENDER_CHEST => 3,
			BlockIds::SIGN_POST, BlockIds::WALL_SIGN => 7,
			BlockIds::ENCHANTING_TABLE => 13,
			BlockIds::END_PORTAL => 14,
			BlockIds::BEACON => 15,
			BlockIds::SKULL_BLOCK => 16,
			BlockIds::HOPPER_BLOCK => 18,
			BlockIds::STANDING_BANNER, BlockIds::WALL_BANNER => 20,
			BlockIds::END_GATEWAY => 22,
			default => null
		};
	}

	/**
	 * @return int[]|null
	 */
	private static function captureAboveBottomSlice(Chunk $chunk, int $syAbove) : ?array{
		if($syAbove >= self::SECTION_COUNT){
			return null;
		}
		$sub = $chunk->getSubChunk($syAbove, false);
		if($sub->isEmpty(false)){
			return null;
		}
		$slice = [];
		for($z = 0; $z < 16; $z++){
			for($x = 0; $x < 16; $x++){
				$slice[($z << 4) | $x] = $sub->getFullBlock($x, 0, $z);
			}
		}
		return $slice;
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
				$secBorder = $snapshot["borders"][$sy] ?? null;
				self::writeBlockSection($sectionStream, $sec["blocks"], $protocol, $secBorder);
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

		$blockEntities = $snapshot["blockEntities"] ?? [];
		$out->writeVarInt(count($blockEntities));
		if(!empty($blockEntities)){
			$emptyNbt = new CompoundTag("");
			$gatewayNbt = new CompoundTag("", [
				new LongTag("Age", 0),
				new ByteTag("ExactTeleport", 1),
			]);
			foreach($blockEntities as $be){
				$out->writeByte((int) $be["packedXZ"]);
				$out->writeShort((int) $be["y"]);
				$out->writeVarInt((int) $be["type"]);
				$out->writeAnonymousNbt(!empty($be["gateway"]) ? $gatewayNbt : $emptyNbt);
			}
		}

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
	 * Non-full-cube blocks that fences, panes, bars, and walls should NOT connect to as solid blocks.
	 * Self-contained so AsyncPool workers never require main-thread BlockFactory initialization.
	 *
	 * @var array<int, bool>
	 */
	private const NON_CUBE_BLOCKS = [
		0 => true, 6 => true, 8 => true, 9 => true, 10 => true, 11 => true,
		20 => true, 26 => true, 27 => true, 28 => true, 30 => true, 31 => true,
		32 => true, 34 => true, 37 => true, 38 => true, 39 => true, 40 => true,
		44 => true, 50 => true, 51 => true, 53 => true, 54 => true, 55 => true,
		59 => true, 63 => true, 64 => true, 65 => true, 66 => true, 67 => true,
		68 => true, 69 => true, 70 => true, 71 => true, 72 => true, 75 => true,
		76 => true, 77 => true, 78 => true, 79 => true, 81 => true, 83 => true,
		85 => true, 90 => true, 92 => true, 93 => true, 94 => true, 95 => true,
		96 => true, 101 => true, 102 => true, 104 => true, 105 => true, 106 => true,
		107 => true, 108 => true, 109 => true, 111 => true, 113 => true, 114 => true,
		115 => true, 116 => true, 117 => true, 118 => true, 119 => true, 120 => true,
		122 => true, 126 => true, 127 => true, 128 => true, 130 => true, 131 => true,
		132 => true, 134 => true, 135 => true, 136 => true, 139 => true, 140 => true,
		141 => true, 142 => true, 143 => true, 144 => true, 145 => true, 146 => true,
		147 => true, 148 => true, 149 => true, 150 => true, 151 => true, 154 => true,
		156 => true, 158 => true, 160 => true, 163 => true, 164 => true, 166 => true,
		167 => true, 171 => true, 175 => true, 176 => true, 177 => true, 178 => true,
		180 => true, 182 => true, 183 => true, 184 => true, 185 => true, 186 => true,
		187 => true, 193 => true, 194 => true, 195 => true, 196 => true, 197 => true,
		199 => true, 200 => true, 203 => true, 208 => true, 209 => true, 240 => true,
		241 => true, 244 => true,
	];

	private static function isConnectableBlockId(int $lid) : bool{
		return $lid === 85 || $lid === 101 || $lid === 102 || $lid === 113 || $lid === 139 || $lid === 160;
	}

	private static function isFenceGateId(int $id) : bool{
		return $id === 107 || ($id >= 183 && $id <= 187);
	}

	private static function isFullCubeForConnect(int $id) : bool{
		return $id > 0 && !isset(self::NON_CUBE_BLOCKS[$id]);
	}

	private static function canConnectDir(int $selfId, int $otherId) : bool{
		if($selfId === 85){
			return $otherId === 85 || self::isFenceGateId($otherId) || self::isFullCubeForConnect($otherId);
		}
		if($selfId === 113){
			return $otherId === 113 || self::isFenceGateId($otherId) || self::isFullCubeForConnect($otherId);
		}
		if($selfId === 101 || $selfId === 102 || $selfId === 160){
			return $otherId === 101 || $otherId === 102 || $otherId === 160 || $otherId === 20 || $otherId === 95 || $otherId === 241 || self::isFullCubeForConnect($otherId);
		}
		if($selfId === 139){
			return $otherId === 139 || self::isFenceGateId($otherId) || $otherId === 20 || self::isFullCubeForConnect($otherId);
		}
		return false;
	}

	/**
	 * Adjusts default Java fence/pane/bar/wall blockstate to match active neighbor connections.
	 */
	private static function applyConnectionState(int $protocol, int $lid, int $meta, bool $north, bool $east, bool $south, bool $west, int $aboveId) : int{
		$baseUnconn = JavaMappings::blockToJavaState($protocol, $lid, $meta);
		if($baseUnconn <= 0){
			return 0;
		}
		if($lid === 139){
			$min = $baseUnconn - 3;
			$n = $north ? 1 : 0;
			$e = $east ? 1 : 0;
			$s = $south ? 1 : 0;
			$w = $west ? 1 : 0;
			$straightNS = ($n === 1 && $s === 1 && $e === 0 && $w === 0);
			$straightEW = ($e === 1 && $w === 1 && $n === 0 && $s === 0);
			$up = (!$straightNS && !$straightEW) || $aboveId !== 0;
			return $min + ($e * 108) + ($n * 36) + ($s * 12) + ($up ? 0 : 6) + 3 + $w;
		}
		return $baseUnconn - ($east ? 16 : 0) - ($north ? 8 : 0) - ($south ? 4 : 0) - ($west ? 1 : 0);
	}

	public static function resolveBlockUpdateJavaState(int $protocol, ?Level $level, int $x, int $y, int $z, int $lid, int $meta) : int{
		if($lid === 0){
			return 0;
		}
		if($level === null || !self::isConnectableBlockId($lid)){
			return JavaMappings::blockToJavaState($protocol, $lid, $meta);
		}
		$n = self::canConnectDir($lid, $level->getBlockIdAt($x, $y, $z - 1));
		$s = self::canConnectDir($lid, $level->getBlockIdAt($x, $y, $z + 1));
		$w = self::canConnectDir($lid, $level->getBlockIdAt($x - 1, $y, $z));
		$e = self::canConnectDir($lid, $level->getBlockIdAt($x + 1, $y, $z));
		$above = $y < 255 ? $level->getBlockIdAt($x, $y + 1, $z) : 0;
		return self::applyConnectionState($protocol, $lid, $meta, $n, $e, $s, $w, $above);
	}

	/**
	 * @param int[] $legacyFullBlocks 4096 blocks ordered YZX
	 * @param array<string, mixed>|null $border
	 */
	private static function writeBlockSection(JavaBinaryStream $stream, array $legacyFullBlocks, int $protocol, ?array $border = null) : void{
		$is26 = $protocol >= JavaProtocol::PROTOCOL_26_1;
		$nonAirCount = 0;
		$fluidCount = 0;
		$states = [];
		$paletteIndex = [];
		$palette = [];
		$hasBorders = $border !== null;

		foreach($legacyFullBlocks as $idx => $full){
			$lid = $full >> 4;
			$meta = $full & 0x0f;
			if($lid === 0){
				$jState = 0;
			}elseif(self::isConnectableBlockId($lid)){
				$x = $idx & 0x0f;
				$z = ($idx >> 4) & 0x0f;
				$y = ($idx >> 8) & 0x0f;
				$bIdx = ($y << 4) | $z;
				$nFull = $z > 0 ? $legacyFullBlocks[$idx - 16] : ($hasBorders ? ($border["n"][($y << 4) | $x] ?? 0) : 0);
				$sFull = $z < 15 ? $legacyFullBlocks[$idx + 16] : ($hasBorders ? ($border["s"][($y << 4) | $x] ?? 0) : 0);
				$wFull = $x > 0 ? $legacyFullBlocks[$idx - 1] : ($hasBorders ? ($border["w"][$bIdx] ?? 0) : 0);
				$eFull = $x < 15 ? $legacyFullBlocks[$idx + 1] : ($hasBorders ? ($border["e"][$bIdx] ?? 0) : 0);
				$aFull = $y < 15 ? $legacyFullBlocks[$idx + 256] : (($hasBorders && $border["up"] !== null) ? ($border["up"][($z << 4) | $x] ?? 0) : 0);
				$jState = self::applyConnectionState(
					$protocol,
					$lid,
					$meta,
					self::canConnectDir($lid, $nFull >> 4),
					self::canConnectDir($lid, $eFull >> 4),
					self::canConnectDir($lid, $sFull >> 4),
					self::canConnectDir($lid, $wFull >> 4),
					$aFull >> 4
				);
			}else{
				$jState = JavaMappings::blockToJavaState($protocol, $lid, $meta);
			}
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
