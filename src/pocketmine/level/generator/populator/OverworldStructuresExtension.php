<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\level\generator\populator;

use pocketmine\block\Block;
use pocketmine\level\biome\Biome;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\normal\Normal;
use function abs;
use function count;
use function is_array;
use function max;
use function min;
use function round;
use function sqrt;

/**
 * Mid-era vanilla Overworld structures (Jungle Temple, Pillager Outpost,
 * Woodland Mansion, Ocean Monument, Shipwreck, Ocean Ruins, Ruined Portal,
 * and Underground Fossil), sharing StructurePopulator's chunk-clipped primitives.
 */
trait OverworldStructuresExtension{

	/** @var array<string, mixed> */
	private static array $anchorCache = [];

	/**
	 * Resolves [enabled, regionChunks, chancePct, basementChance] for a structure key.
	 *
	 * @return array{0:bool,1:int,2:int,3:int}
	 */
	private function resolveStructureRule(string $key, int $defRegion, int $defChance, int $defBasement = 50) : array{
		if(isset($this->config["enabled"]) && !$this->config["enabled"]){
			return [false, $defRegion, 0, $defBasement];
		}
		$entry = $this->config[$key] ?? [];
		$enabled = (bool) ($entry["enabled"] ?? true);
		$region = max(8, min(96, (int) ($entry["region"] ?? $defRegion)));
		$chance = max(0, min(100, (int) ($entry["chance"] ?? $defChance)));
		$basement = max(0, min(100, (int) ($entry["basement-chance"] ?? $defBasement)));
		return [$enabled && $chance > 0, $region, $chance, $basement];
	}

	/**
	 * Deterministic multi-probe region locator: evaluates up to $maxProbes candidate
	 * chunks inside (rx, rz) using fast noise sampling and caches the first valid spot.
	 * Ensures configurable rarity without failing on 95% of regions.
	 *
	 * @param array<int, bool> $allowedBiomes
	 * @return array{0:int,1:int,2:int,3:int,4:int}|null [hash, ox, oz, gy, centerChunkHash]
	 */
	private function findValidatedSpot(
		ChunkManager $level, int $chunkX, int $chunkZ, int $seed, ?Normal $gen,
		string $key, int $defRegion, int $defChance, int $salt,
		int $w, int $d, int $offsetX, int $offsetZ,
		array $allowedBiomes, int $maxSpan, int $minY, int $maxY,
		bool $allowWater = false, bool $skipNearVillage = true, int $chunkRadius = 2, int $maxProbes = 16
	) : ?array{
		[$enabled, $region, $chance] = $this->resolveStructureRule($key, $defRegion, $defChance);
		if(!$enabled){
			return null;
		}
		$rx = self::floorDiv($chunkX, $region);
		$rz = self::floorDiv($chunkZ, $region);
		$h = self::regionHash($rx, $rz, $seed, $salt);
		if((abs($h >> 19) % 100) >= $chance){
			return null;
		}

		$cacheKey = "$seed:$salt:$region:$chance:$rx:$rz";
		if(isset(self::$anchorCache[$cacheKey])){
			$winner = self::$anchorCache[$cacheKey];
		}else{
			$winner = false;
			$margin = min(4, max(1, (int) ($region / 5)));
			$span = max(1, $region - $margin * 2);
			$probes = $gen !== null ? $maxProbes : 1;

			for($p = 0; $p < $probes; ++$p){
				$ph = $p === 0 ? $h : self::regionHash($rx + $p * 17, $rz - $p * 31, $seed, $salt ^ ($p * 0x9E3779));
				$ccx = $rx * $region + $margin + (abs($ph) % $span);
				$ccz = $rz * $region + $margin + (abs($ph >> 8) % $span);

				if($skipNearVillage && VillagePopulator::hasVillageInRegion($ccx, $ccz, $seed, $this->config)){
					continue;
				}
				$ox = ($ccx << 4) + $offsetX;
				$oz = ($ccz << 4) + $offsetZ;
				$cxMid = $ox + (int) ($w / 2);
				$czMid = $oz + (int) ($d / 2);

				[, $biome] = $this->sampleSurface($level, $cxMid, $czMid, $gen);
				if(!isset($allowedBiomes[$biome])){
					continue;
				}
				if(!$this->footprintBiomesValid($level, $ox, $oz, $w, $d, $gen, $allowedBiomes)){
					continue;
				}
				$stats = $this->measureFootprint($level, $ox, $oz, $w, $d, $gen, $allowWater);
				if($stats === null || $stats[2] > $maxSpan){
					continue;
				}
				$gy = $stats[0];
				if($gy < $minY || $gy > $maxY){
					continue;
				}
				$winner = [$ph, $ccx, $ccz, $ox, $oz, $gy];
				break;
			}
			if(count(self::$anchorCache) > 1024){
				self::$anchorCache = [];
			}
			self::$anchorCache[$cacheKey] = $winner;
		}

		if(!is_array($winner)){
			return null;
		}
		[$wh, $ccx, $ccz, $ox, $oz, $gy] = $winner;
		if(abs($chunkX - $ccx) > $chunkRadius || abs($chunkZ - $ccz) > $chunkRadius){
			return null;
		}
		if(!$this->overlapsChunk($ox, $oz, $w, $d, $chunkX, $chunkZ)){
			return null;
		}
		return [$wh, $ox, $oz, $gy, $h];
	}

	/**
	 * Computes deterministic region anchor and checks overlap & rarity chance.
	 *
	 * @return array{0:int,1:int,2:int}|null [hash, centerChunkX, centerChunkZ]
	 */
	private function pickRegionAnchor(
		int $chunkX, int $chunkZ, int $seed,
		string $key, int $defRegion, int $defChance,
		int $salt, int $chunkRadius = 1, bool $skipNearVillage = true
	) : ?array{
		[$enabled, $region, $chance] = $this->resolveStructureRule($key, $defRegion, $defChance);
		if(!$enabled){
			return null;
		}
		$rx = self::floorDiv($chunkX, $region);
		$rz = self::floorDiv($chunkZ, $region);
		$h = self::regionHash($rx, $rz, $seed, $salt);
		if((abs($h >> 19) % 100) >= $chance){
			return null;
		}
		$margin = min(5, max(2, (int) ($region / 4)));
		$span = max(1, $region - $margin * 2);
		$ccx = $rx * $region + $margin + (abs($h) % $span);
		$ccz = $rz * $region + $margin + (abs($h >> 8) % $span);
		if(abs($chunkX - $ccx) > $chunkRadius || abs($chunkZ - $ccz) > $chunkRadius){
			return null;
		}
		if($skipNearVillage && VillagePopulator::hasVillageInRegion($ccx, $ccz, $seed, $this->config)){
			return null;
		}
		return [$h, $ccx, $ccz];
	}

	/**
	 * Verifies corner biome uniformity when avoid-biome-borders is enabled.
	 *
	 * @param array<int, bool> $allowedBiomes
	 */
	private function footprintBiomesValid(ChunkManager $level, int $ox, int $oz, int $w, int $d, ?Normal $gen, array $allowedBiomes) : bool{
		if(!($this->config["avoid-biome-borders"] ?? true)){
			return true;
		}
		foreach([[$ox, $oz], [$ox + $w - 1, $oz], [$ox, $oz + $d - 1], [$ox + $w - 1, $oz + $d - 1]] as [$cx, $cz]){
			[, $bid] = $this->sampleSurface($level, $cx, $cz, $gen);
			if(!isset($allowedBiomes[$bid])){
				return false;
			}
		}
		return true;
	}

	/**
	 * Jungle Temple (13x15) with tripwire dispenser trap, lever alcove & 2 loot chests.
	 */
	private function tryJungleTemple(ClippedChunkManager $out, ChunkManager $level, int $chunkX, int $chunkZ, int $seed, ?Normal $gen) : void{
		$w = 13;
		$d = 15;
		$allowed = [Biome::FOREST => true, Biome::BIRCH_FOREST => true, Biome::SWAMP => true, Biome::SMALL_MOUNTAINS => true];
		$spot = $this->findValidatedSpot(
			$level, $chunkX, $chunkZ, $seed, $gen,
			"jungle-temple", 18, 85, 0xA1B2C3,
			$w, $d, 1, 1, $allowed, 5, 64, 88, false, true, 2, 20
		);
		if($spot === null){
			return;
		}
		[, $ox, $oz, $gy] = $spot;

		$this->clearVegetatedSpace($out, $ox - 1, $gy, $oz - 1, $w + 2, 12, $d + 2);

		// Grounded mossy base + floor + stepped 3-tier mossy pyramid
		for($lx = 0; $lx < $w; ++$lx){
			for($lz = 0; $lz < $d; ++$lz){
				$wx = $ox + $lx;
				$wz = $oz + $lz;
				$this->groundColumn($out, $wx, $gy, $wz, Block::MOSSY_COBBLESTONE, 0, 10);
				$mh = abs($wx * 13 + $wz * 29);
				$stoneId = ($mh % 3 === 0) ? Block::MOSSY_COBBLESTONE : Block::COBBLESTONE;
				$this->setBlock($out, $wx, $gy, $wz, $stoneId, 0);
			}
		}

		// Lower hall (ly = 1..4)
		for($ly = 1; $ly <= 4; ++$ly){
			for($lx = 0; $lx < $w; ++$lx){
				for($lz = 0; $lz < $d; ++$lz){
					$isWall = ($lx === 0 || $lx === $w - 1 || $lz === 0 || $lz === $d - 1);
					$mh = abs(($ox + $lx) * 19 + ($oz + $lz) * 7 + $ly * 11);
					if(!$isWall){
						$this->setBlock($out, $ox + $lx, $gy + $ly, $oz + $lz, Block::AIR, 0);
						continue;
					}
					$slit = ($ly === 2 && (($lx === 0 || $lx === $w - 1) && ($lz % 4 === 3)));
					if($lz === 0 && $lx >= 5 && $lx <= 7 && $ly <= 3){
						$this->setBlock($out, $ox + $lx, $gy + $ly, $oz + $lz, Block::AIR, 0);
					}elseif($slit){
						$this->setBlock($out, $ox + $lx, $gy + $ly, $oz + $lz, Block::AIR, 0);
					}else{
						$this->setBlock($out, $ox + $lx, $gy + $ly, $oz + $lz, ($mh % 3 === 0) ? Block::MOSSY_COBBLESTONE : Block::COBBLESTONE, 0);
					}
				}
			}
		}

		// Upper stepped tiers (tier 1: inset 2 y=5..7, tier 2: inset 4 y=8..9)
		foreach([[2, 5, 7], [4, 8, 9]] as [$ins, $y0, $y1]){
			for($ly = $y0; $ly <= $y1; ++$ly){
				for($lx = $ins; $lx < $w - $ins; ++$lx){
					for($lz = $ins; $lz < $d - $ins; ++$lz){
						$edge = ($lx === $ins || $lx === $w - 1 - $ins || $lz === $ins || $lz === $d - 1 - $ins || $ly === $y1);
						$mh = abs(($ox + $lx) * 17 + ($oz + $lz) * 23 + $ly);
						$this->setBlock($out, $ox + $lx, $gy + $ly, $oz + $lz, $edge ? (($mh % 2 === 0) ? Block::MOSSY_COBBLESTONE : Block::COBBLESTONE) : Block::AIR, 0);
					}
				}
			}
		}

		// Interior stone staircase up & basement treasure vault below
		for($s = 0; $s < 4; ++$s){
			$this->setBlock($out, $ox + 6, $gy + 1 + $s, $oz + 8 + $s, Block::COBBLESTONE_STAIRS, 3);
		}
		// Upper shrine chest
		$this->setBlock($out, $ox + 6, $gy + 6, $oz + 7, Block::CHEST, 2);

		// Underground trap & treasure vault (gy - 4 .. gy - 1)
		for($lx = 2; $lx <= 10; ++$lx){
			for($lz = 3; $lz <= 11; ++$lz){
				$isWall = ($lx === 2 || $lx === 10 || $lz === 3 || $lz === 11);
				for($ly = -4; $ly <= -1; ++$ly){
					if($ly === -4 || $isWall){
						$this->setBlock($out, $ox + $lx, $gy + $ly, $oz + $lz, (($lx + $lz + $ly) % 3 === 0) ? Block::MOSSY_COBBLESTONE : Block::COBBLESTONE, 0);
					}else{
						$this->setBlock($out, $ox + $lx, $gy + $ly, $oz + $lz, Block::AIR, 0);
					}
				}
			}
		}
		// Descent stairs down into basement on West side (lx = 3..4, lz = 10 -> 7)
		for($s = 0; $s < 3; ++$s){
			$this->setBlock($out, $ox + 3, $gy - $s, $oz + 10 - $s, Block::AIR, 0);
			$this->setBlock($out, $ox + 3, $gy - 1 - $s, $oz + 10 - $s, Block::COBBLESTONE_STAIRS, 2);
		}
		// Tripwire corridor across basement + arrow Dispenser + 3 Levers on Chiseled Stone Brick + Vault Chest
		$this->setBlock($out, $ox + 4, $gy - 3, $oz + 5, Block::TRIPWIRE_HOOK, 3);
		$this->setBlock($out, $ox + 5, $gy - 3, $oz + 5, Block::TRIPWIRE, 0);
		$this->setBlock($out, $ox + 6, $gy - 3, $oz + 5, Block::TRIPWIRE_HOOK, 1);
		$this->setBlock($out, $ox + 4, $gy - 3, $oz + 4, Block::DISPENSER, 3);
		$this->setBlock($out, $ox + 7, $gy - 2, $oz + 4, Block::STONE_BRICK, 3);
		$this->setBlock($out, $ox + 8, $gy - 2, $oz + 4, Block::STONE_BRICK, 3);
		$this->setBlock($out, $ox + 9, $gy - 2, $oz + 4, Block::STONE_BRICK, 3);
		$this->setBlock($out, $ox + 7, $gy - 2, $oz + 5, Block::LEVER, 3);
		$this->setBlock($out, $ox + 8, $gy - 2, $oz + 5, Block::LEVER, 3);
		$this->setBlock($out, $ox + 9, $gy - 2, $oz + 5, Block::LEVER, 3);
		$this->setBlock($out, $ox + 9, $gy - 3, $oz + 9, Block::CHEST, 4);
		$this->setBlock($out, $ox + 8, $gy - 3, $oz + 9, Block::CHEST, 4);
		$this->setBlock($out, $ox + 6, $gy - 1, $oz + 6, Block::TORCH, 5);

		// Drape decorative vines along outer south/east/west facade
		for($lx = 1; $lx < $w - 1; ++$lx){
			if(($lx & 1) === 1){
				for($vy = 2; $vy <= 4; ++$vy){
					$this->setBlock($out, $ox + $lx, $gy + $vy, $oz - 1, Block::VINE, 1);
					$this->setBlock($out, $ox + $lx, $gy + $vy, $oz + $d, Block::VINE, 4);
				}
			}
		}
	}

	/**
	 * Igloo underground Stone Brick Basement with ladder shaft, Brewing Stand, Cauldron, Furnace & Chest.
	 */
	private function buildIglooBasement(ClippedChunkManager $out, int $cx, int $gy, int $cz) : void{
		// Oak trapdoor flush in igloo floor + vertical shaft down 10 blocks
		$this->setBlock($out, $cx + 2, $gy, $cz + 2, Block::TRAPDOOR, 0);
		for($dy = -1; $dy >= -9; --$dy){
			$this->setBlock($out, $cx + 2, $gy + $dy, $cz + 2, Block::AIR, 0);
			foreach([[-1, 0], [1, 0], [0, -1], [0, 1]] as [$sx, $sz]){
				$this->setBlock($out, $cx + 2 + $sx, $gy + $dy, $cz + 2 + $sz, Block::STONE_BRICK, (($dy & 3) === 0) ? 2 : 0);
			}
			if($dy < 0){
				$this->setBlock($out, $cx + 2, $gy + $dy, $cz + 2, Block::LADDER, 2);
			}
		}

		// 7x5x7 subterranean laboratory chamber
		$floorY = $gy - 12;
		for($dx = -3; $dx <= 3; ++$dx){
			for($dz = -3; $dz <= 3; ++$dz){
				$isWall = (abs($dx) === 3 || abs($dz) === 3);
				for($ly = 0; $ly <= 4; ++$ly){
					$wy = $floorY + $ly;
					if($ly === 0 || $ly === 4 || $isWall){
						if($dx === 2 && $dz === 2 && $ly === 4){
							$this->setBlock($out, $cx + $dx, $wy, $cz + $dz, Block::LADDER, 2);
						}else{
							$m = (abs($dx * 7 + $dz * 13 + $ly) % 5 === 0) ? 1 : 0;
							$this->setBlock($out, $cx + $dx, $wy, $cz + $dz, Block::STONE_BRICK, $m);
						}
					}else{
						$this->setBlock($out, $cx + $dx, $wy, $cz + $dz, Block::AIR, 0);
					}
				}
			}
		}

		// Carpet, Brewing Stand, Cauldron, Furnace, Chest, and Iron Bars holding alcove
		$this->setBlock($out, $cx, $floorY + 1, $cz, Block::CARPET, 14);
		$this->setBlock($out, $cx - 2, $floorY + 1, $cz - 2, Block::BREWING_STAND_BLOCK, 0);
		$this->setBlock($out, $cx - 1, $floorY + 1, $cz - 2, Block::CAULDRON_BLOCK, 0);
		$this->setBlock($out, $cx - 2, $floorY + 1, $cz, Block::FURNACE, 5);
		$this->setBlock($out, $cx + 2, $floorY + 1, $cz - 2, Block::CHEST, 3);
		$this->setBlock($out, $cx, $floorY + 2, $cz - 2, Block::REDSTONE_TORCH, 5);

		// Holding cell corner partitioned with Iron Bars
		$this->setBlock($out, $cx - 1, $floorY + 1, $cz + 1, Block::IRON_BARS, 0);
		$this->setBlock($out, $cx - 1, $floorY + 2, $cz + 1, Block::IRON_BARS, 0);
		$this->setBlock($out, $cx - 2, $floorY + 1, $cz + 1, Block::IRON_BARS, 0);
		$this->setBlock($out, $cx - 2, $floorY + 2, $cz + 1, Block::IRON_BARS, 0);
	}

	/**
	 * Pillager Outpost (Watchtower + surrounding Tent, Target, Log Pile & Dark Oak Cage).
	 */
	private function tryPillagerOutpost(ClippedChunkManager $out, ChunkManager $level, int $chunkX, int $chunkZ, int $seed, ?Normal $gen) : void{
		$allowed = [Biome::PLAINS => true, Biome::DESERT => true, Biome::TAIGA => true, Biome::ICE_PLAINS => true, Biome::FOREST => true, Biome::BIRCH_FOREST => true];
		$spot = $this->findValidatedSpot(
			$level, $chunkX, $chunkZ, $seed, $gen,
			"pillager-outpost", 18, 85, 0xB4C5D6,
			19, 19, -1, -1, $allowed, 5, 64, 88, false, true, 2, 16
		);
		if($spot === null){
			return;
		}
		[, $ox, $oz, $gy] = $spot;
		$cx = $ox + 9;
		$cz = $oz + 9;

		$this->clearVegetatedSpace($out, $ox, $gy, $oz, 19, 17, 19);

		// 1. 9x9 Watchtower anchored solidly on cobblestone skirt
		for($dx = -4; $dx <= 4; ++$dx){
			for($dz = -4; $dz <= 4; ++$dz){
				$wx = $cx + $dx;
				$wz = $cz + $dz;
				$this->groundColumn($out, $wx, $gy, $wz, Block::COBBLESTONE, 0, 10);
				$this->setBlock($out, $wx, $gy, $wz, (($dx * $dz) & 1) ? Block::MOSSY_COBBLESTONE : Block::COBBLESTONE, 0);
			}
		}

		// Ground cobblestone keep (y = 1..4)
		for($ly = 1; $ly <= 4; ++$ly){
			for($dx = -3; $dx <= 3; ++$dx){
				for($dz = -3; $dz <= 3; ++$dz){
					$isWall = (abs($dx) === 3 || abs($dz) === 3);
					$isPillar = (abs($dx) === 3 && abs($dz) === 3);
					$wx = $cx + $dx;
					$wz = $cz + $dz;
					if($isPillar){
						$this->setBlock($out, $wx, $gy + $ly, $wz, Block::LOG2, 1); // Dark Oak Log
					}elseif($isWall){
						if(($dx === 0 || $dz === 0) && $ly <= 2){
							$this->setBlock($out, $wx, $gy + $ly, $wz, Block::AIR, 0);
						}else{
							$this->setBlock($out, $wx, $gy + $ly, $wz, ($ly === 4) ? Block::PLANKS : Block::COBBLESTONE, ($ly === 4) ? 5 : 0);
						}
					}else{
						$this->setBlock($out, $wx, $gy + $ly, $wz, Block::AIR, 0);
					}
				}
			}
		}

		// Middle Birch & Dark Oak timber tower shaft (y = 5..8)
		for($ly = 5; $ly <= 8; ++$ly){
			for($dx = -3; $dx <= 3; ++$dx){
				for($dz = -3; $dz <= 3; ++$dz){
					$isWall = (abs($dx) === 3 || abs($dz) === 3);
					$isPillar = (abs($dx) === 3 && abs($dz) === 3);
					$wx = $cx + $dx;
					$wz = $cz + $dz;
					if($ly === 5 && !$isWall){
						$this->setBlock($out, $wx, $gy + $ly, $wz, Block::PLANKS, 2); // Birch interior floor
						continue;
					}
					if($isPillar){
						$this->setBlock($out, $wx, $gy + $ly, $wz, Block::LOG2, 1);
					}elseif($isWall){
						if($ly === 7 && (abs($dx) === 1 || abs($dz) === 1)){
							$this->setBlock($out, $wx, $gy + $ly, $wz, Block::FENCE, 5); // Dark Oak Fence windows
						}else{
							$this->setBlock($out, $wx, $gy + $ly, $wz, Block::PLANKS, 2);
						}
					}else{
						$this->setBlock($out, $wx, $gy + $ly, $wz, Block::AIR, 0);
					}
				}
			}
		}

		// Top lookout overhanging balcony (y = 9..13)
		for($dx = -4; $dx <= 4; ++$dx){
			for($dz = -4; $dz <= 4; ++$dz){
				$wx = $cx + $dx;
				$wz = $cz + $dz;
				$outer = (abs($dx) === 4 || abs($dz) === 4);
				$this->setBlock($out, $wx, $gy + 9, $wz, Block::PLANKS, 5);
				if($outer){
					if(abs($dx) === 4 && abs($dz) === 4){
						for($ry = 10; $ry <= 12; ++$ry){
							$this->setBlock($out, $wx, $gy + $ry, $wz, Block::LOG2, 1);
						}
					}else{
						$this->setBlock($out, $wx, $gy + 10, $wz, Block::FENCE, 5);
					}
				}
				if(abs($dx) <= 3 && abs($dz) <= 3){
					$this->setBlock($out, $wx, $gy + 13, $wz, Block::PLANKS, 5);
				}
				if((abs($dx) === 4 || abs($dz) === 4) && !(abs($dx) === 4 && abs($dz) === 4)){
					$this->setBlock($out, $wx, $gy + 13, $wz, Block::STONE_SLAB, 5);
				}
			}
		}
		// Pyramidal Dark Oak Roof peak (y = 14..15)
		for($dx = -2; $dx <= 2; ++$dx){
			for($dz = -2; $dz <= 2; ++$dz){
				$this->setBlock($out, $cx + $dx, $gy + 14, $cz + $dz, Block::PLANKS, 5);
				if(abs($dx) <= 1 && abs($dz) <= 1){
					$this->setBlock($out, $cx + $dx, $gy + 15, $cz + $dz, Block::COBBLESTONE_WALL, 0);
				}
			}
		}
		// Internal ladder shaft to lookout + chest + banners + torches
		for($ly = 1; $ly <= 9; ++$ly){
			$this->setBlock($out, $cx, $gy + $ly, $cz - 2, Block::LADDER, 3);
		}
		$this->setBlock($out, $cx, $gy + 10, $cz + 2, Block::CHEST, 2);
		$this->setBlock($out, $cx - 2, $gy + 10, $cz - 2, Block::CRAFTING_TABLE, 0);
		$this->setBlock($out, $cx + 2, $gy + 10, $cz + 2, Block::TORCH, 5);
		$this->setBlock($out, $cx, $gy + 16, $cz, Block::STANDING_BANNER, 0);
		$this->setBlock($out, $cx, $gy + 6, $cz + 4, Block::WALL_BANNER, 3);

		// 2. Surrounding Outpost features (clipped cleanly)
		// Wool tent on West side (-7, 0)
		[$tentY,] = $this->sampleSurface($level, $cx - 7, $cz, $gen);
		if($tentY >= 63 && $tentY <= 88){
			for($dz = -2; $dz <= 2; ++$dz){
				$this->setBlock($out, $cx - 8, $tentY + 1, $cz + $dz, Block::FENCE, 5);
				$this->setBlock($out, $cx - 6, $tentY + 1, $cz + $dz, Block::FENCE, 5);
				$this->setBlock($out, $cx - 8, $tentY + 2, $cz + $dz, Block::WOOL, ($dz & 1) ? 14 : 0);
				$this->setBlock($out, $cx - 6, $tentY + 2, $cz + $dz, Block::WOOL, ($dz & 1) ? 14 : 0);
				$this->setBlock($out, $cx - 7, $tentY + 3, $cz + $dz, Block::WOOL, ($dz & 1) ? 14 : 0);
			}
			$this->setBlock($out, $cx - 7, $tentY + 1, $cz, Block::CRAFTING_TABLE, 0);
		}

		// Target dummy on East side (+7, +4) & Dark Oak Cage at (+7, -5)
		[$tY,] = $this->sampleSurface($level, $cx + 7, $cz + 4, $gen);
		if($tY >= 63 && $tY <= 88){
			$this->setBlock($out, $cx + 7, $tY + 1, $cz + 4, Block::FENCE, 5);
			$this->setBlock($out, $cx + 7, $tY + 2, $cz + 4, Block::HAY_BALE, 0);
			$this->setBlock($out, $cx + 7, $tY + 3, $cz + 4, Block::PUMPKIN, 0);
		}
		[$cY,] = $this->sampleSurface($level, $cx + 7, $cz - 5, $gen);
		if($cY >= 63 && $cY <= 88){
			for($dx = -1; $dx <= 1; ++$dx){
				for($dz = -1; $dz <= 1; ++$dz){
					$this->groundColumn($out, $cx + 7 + $dx, $cY, $cz - 5 + $dz, Block::COBBLESTONE, 0, 4);
					$edge = (abs($dx) === 1 || abs($dz) === 1);
					if($edge){
						$this->setBlock($out, $cx + 7 + $dx, $cY + 1, $cz - 5 + $dz, Block::FENCE, 5);
						$this->setBlock($out, $cx + 7 + $dx, $cY + 2, $cz - 5 + $dz, Block::FENCE, 5);
					}
					$this->setBlock($out, $cx + 7 + $dx, $cY + 3, $cz - 5 + $dz, Block::WOODEN_SLAB, 5);
				}
			}
			$this->setBlock($out, $cx + 7, $cY + 1, $cz - 4, Block::DARK_OAK_FENCE_GATE, 0);
		}
	}

	/**
	 * Woodland Mansion (23x23, 3-story Dark Oak & Cobblestone manor with foundation skirt).
	 */
	private function tryWoodlandMansion(ClippedChunkManager $out, ChunkManager $level, int $chunkX, int $chunkZ, int $seed, ?Normal $gen) : void{
		$w = 23;
		$d = 23;
		$allowed = [Biome::FOREST => true, Biome::BIRCH_FOREST => true, Biome::TAIGA => true, Biome::SMALL_MOUNTAINS => true];
		$spot = $this->findValidatedSpot(
			$level, $chunkX, $chunkZ, $seed, $gen,
			"woodland-mansion", 22, 85, 0xC7D8E9,
			$w, $d, -3, -3, $allowed, 7, 64, 88, false, true, 2, 20
		);
		if($spot === null){
			return;
		}
		[, $ox, $oz, $gy] = $spot;

		$this->clearVegetatedSpace($out, $ox - 1, $gy, $oz - 1, $w + 2, 19, $d + 2);

		// 1. Solid Cobblestone foundation skirt (fills slopes so mansion never floats)
		for($lx = 0; $lx < $w; ++$lx){
			for($lz = 0; $lz < $d; ++$lz){
				$wx = $ox + $lx;
				$wz = $oz + $lz;
				if(!$out->contains($wx, $wz)){
					continue;
				}
				$this->groundColumn($out, $wx, $gy, $wz, Block::COBBLESTONE, 0, 12);
				$isBorder = ($lx <= 1 || $lx >= $w - 2 || $lz <= 1 || $lz >= $d - 2);
				$this->setBlock($out, $wx, $gy, $wz, $isBorder ? Block::COBBLESTONE : Block::PLANKS, $isBorder ? 0 : 5);
			}
		}

		// 2. Floor 1 (y = 1..5) & Floor 2 (y = 6..11) walls & interior clear
		for($ly = 1; $ly <= 11; ++$ly){
			for($lx = 1; $lx < $w - 1; ++$lx){
				for($lz = 1; $lz < $d - 1; ++$lz){
					$wx = $ox + $lx;
					$wz = $oz + $lz;
					if(!$out->contains($wx, $wz)){
						continue;
					}
					$isOuter = ($lx === 1 || $lx === $w - 2 || $lz === 1 || $lz === $d - 2);
					$isPillar = (($lx === 1 || $lx === $w - 2 || $lx === 7 || $lx === 15) && ($lz === 1 || $lz === $d - 2 || $lz === 7 || $lz === 15));

					if($ly === 6){
						// Floor 2 deck (leave grand foyer stairwell cutout lx=10..12, lz=5..8)
						$isStairGap = ($lx >= 10 && $lx <= 12 && $lz >= 5 && $lz <= 9);
						$this->setBlock($out, $wx, $gy + $ly, $wz, $isStairGap ? Block::AIR : Block::PLANKS, $isStairGap ? 0 : 5);
						continue;
					}

					if(!$isOuter){
						// Interior partition wall down the center at lx=11 except doorways
						if($lx === 11 && $lz >= 11 && !($lz >= 14 && $lz <= 15 && $ly % 6 >= 1 && $ly % 6 <= 3)){
							$this->setBlock($out, $wx, $gy + $ly, $wz, Block::PLANKS, 2);
						}else{
							$this->setBlock($out, $wx, $gy + $ly, $wz, Block::AIR, 0);
						}
						continue;
					}

					// Front entrance portico on South (-Z, lz = 1)
					if($lz === 1 && $lx >= 10 && $lx <= 12 && $ly <= 3){
						$this->setBlock($out, $wx, $gy + $ly, $wz, Block::AIR, 0);
					}elseif($isPillar){
						$this->setBlock($out, $wx, $gy + $ly, $wz, Block::LOG2, 1); // Dark Oak pillar
					}elseif(($ly % 6 === 2 || $ly % 6 === 3) && (($lx % 4 === 3 && ($lz === 1 || $lz === $d - 2)) || ($lz % 4 === 3 && ($lx === 1 || $lx === $w - 2)))){
						$this->setBlock($out, $wx, $gy + $ly, $wz, Block::GLASS_PANE, 0);
					}elseif($ly === 1 || $ly === 11){
						$this->setBlock($out, $wx, $gy + $ly, $wz, Block::COBBLESTONE, 0);
					}else{
						$this->setBlock($out, $wx, $gy + $ly, $wz, Block::PLANKS, 5); // Dark Oak walls
					}
				}
			}
		}

		// Portico archway + steps (lz = 0, lx = 9..13)
		for($lx = 9; $lx <= 13; ++$lx){
			$this->setBlock($out, $ox + $lx, $gy, $oz, Block::COBBLESTONE_STAIRS, 2);
			if($lx === 9 || $lx === 13){
				for($ly = 1; $ly <= 5; ++$ly){
					$this->setBlock($out, $ox + $lx, $gy + $ly, $oz, Block::LOG2, 1);
				}
			}
		}
		for($lx = 10; $lx <= 12; ++$lx){
			$this->setBlock($out, $ox + $lx, $gy + 4, $oz, Block::PLANKS, 5);
			$this->setBlock($out, $ox + $lx, $gy + 5, $oz, Block::COBBLESTONE, 0);
		}
		$this->setBlock($out, $ox + 11, $gy + 1, $oz + 1, Block::DARK_OAK_DOOR_BLOCK, 1);
		$this->setBlock($out, $ox + 11, $gy + 2, $oz + 1, Block::DARK_OAK_DOOR_BLOCK, 8);
		$this->setBlock($out, $ox + 10, $gy + 3, $oz, Block::WALL_BANNER, 2);
		$this->setBlock($out, $ox + 12, $gy + 3, $oz, Block::WALL_BANNER, 2);

		// Red Carpet foyer + Grand Staircase Floor 1 -> Floor 2
		for($lz = 2; $lz <= 9; ++$lz){
			for($lx = 10; $lx <= 12; ++$lx){
				$this->setBlock($out, $ox + $lx, $gy + 1, $oz + $lz, Block::CARPET, 14);
			}
		}
		for($s = 0; $s < 5; ++$s){
			for($lx = 10; $lx <= 12; ++$lx){
				$this->setBlock($out, $ox + $lx, $gy + 1 + $s, $oz + 5 + $s, Block::DARK_OAK_STAIRS, 3);
			}
		}

		// Floor 1 West Banquet Dining Hall & East Iron Bars Cell + Storage
		for($lz = 13; $lz <= 19; ++$lz){
			$this->setBlock($out, $ox + 5, $gy + 1, $oz + $lz, ($lz === 13 || $lz === 19) ? Block::FENCE : Block::WOODEN_SLAB, ($lz === 13 || $lz === 19) ? 5 : 13);
			$this->setBlock($out, $ox + 4, $gy + 1, $oz + $lz, Block::CARPET, 12);
			$this->setBlock($out, $ox + 6, $gy + 1, $oz + $lz, Block::CARPET, 12);
		}
		$this->setBlock($out, $ox + 3, $gy + 1, $oz + 19, Block::CHEST, 2);
		$this->setBlock($out, $ox + 16, $gy + 1, $oz + 19, Block::CHEST, 2);
		$this->setBlock($out, $ox + 18, $gy + 1, $oz + 19, Block::FURNACE, 2);
		for($lx = 15; $lx <= 19; ++$lx){
			$this->setBlock($out, $ox + $lx, $gy + 1, $oz + 13, Block::IRON_BARS, 0);
			$this->setBlock($out, $ox + $lx, $gy + 2, $oz + 13, Block::IRON_BARS, 0);
		}

		// Floor 2 Library (West) & Secret Obsidian Vault (East)
		for($lz = 13; $lz <= 19; ++$lz){
			$this->setBlock($out, $ox + 3, $gy + 7, $oz + $lz, Block::BOOKSHELF, 0);
			$this->setBlock($out, $ox + 3, $gy + 8, $oz + $lz, Block::BOOKSHELF, 0);
		}
		$this->setBlock($out, $ox + 6, $gy + 7, $oz + 16, Block::ENCHANTING_TABLE, 0);
		$this->setBlock($out, $ox + 7, $gy + 7, $oz + 19, Block::CHEST, 2);

		for($lx = 15; $lx <= 18; ++$lx){
			for($lz = 14; $lz <= 17; ++$lz){
				for($ly = 7; $ly <= 9; ++$ly){
					$shell = ($lx === 15 || $lx === 18 || $lz === 14 || $lz === 17 || $ly === 9);
					$this->setBlock($out, $ox + $lx, $gy + $ly, $oz + $lz, $shell ? Block::OBSIDIAN : Block::DIAMOND_BLOCK, 0);
				}
			}
		}
		$this->setBlock($out, $ox + 16, $gy + 7, $oz + 15, Block::CHEST, 2);

		// Floor 2 balcony & Torches
		foreach([[4, 4], [18, 4], [4, 18], [18, 18], [8, 11], [14, 11]] as [$tx, $tz]){
			$this->setBlock($out, $ox + $tx, $gy + 4, $oz + $tz, Block::TORCH, 5);
			$this->setBlock($out, $ox + $tx, $gy + 10, $oz + $tz, Block::TORCH, 5);
		}

		// 3. Tiered Gabled Dark Oak Roof & Attic (y = 12..17)
		for($tier = 0; $tier <= 5; ++$tier){
			$ry = $gy + 12 + $tier;
			for($lx = $tier; $lx < $w - $tier; ++$lx){
				for($lz = $tier; $lz < $d - $tier; ++$lz){
					$wx = $ox + $lx;
					$wz = $oz + $lz;
					if(!$out->contains($wx, $wz)){
						continue;
					}
					$edgeX = ($lx === $tier || $lx === $w - 1 - $tier);
					$edgeZ = ($lz === $tier || $lz === $d - 1 - $tier);
					if($edgeX || $edgeZ || $tier === 5){
						$id = ($tier === 0 || $tier === 5) ? Block::COBBLESTONE : Block::PLANKS;
						$meta = ($id === Block::PLANKS) ? 5 : 0;
						$this->setBlock($out, $wx, $ry, $wz, $id, $meta);
					}elseif($tier === 1){
						$this->setBlock($out, $wx, $ry, $wz, Block::PLANKS, 5); // Attic floor
					}else{
						$this->setBlock($out, $wx, $ry, $wz, Block::AIR, 0);
					}
				}
			}
		}
		$this->setBlock($out, $ox + 11, $gy + 14, $oz + 11, Block::CHEST, 2);
		$this->setBlock($out, $ox + 12, $gy + 14, $oz + 11, Block::TORCH, 5);
	}

	/**
	 * Ocean Monument (23x23 Prismarine monument submerged in Deep Ocean, 8 Gold Blocks inside central vault).
	 */
	private function tryOceanMonument(ClippedChunkManager $out, ChunkManager $level, int $chunkX, int $chunkZ, int $seed, ?Normal $gen) : void{
		$w = 23;
		$d = 23;
		$spot = $this->findValidatedSpot(
			$level, $chunkX, $chunkZ, $seed, $gen,
			"ocean-monument", 22, 85, 0xD8E9FA,
			$w, $d, -3, -3, [Biome::OCEAN => true], 7, 36, 54, true, false, 2, 16
		);
		if($spot === null){
			return;
		}
		[, $ox, $oz, $gy] = $spot;
		$gy = max(36, min(46, $gy));

		// Base slab platform anchored onto ocean floor
		for($lx = 0; $lx < $w; ++$lx){
			for($lz = 0; $lz < $d; ++$lz){
				$wx = $ox + $lx;
				$wz = $oz + $lz;
				if(!$out->contains($wx, $wz)){
					continue;
				}
				$this->groundColumn($out, $wx, $gy, $wz, Block::PRISMARINE, 2, 8);
				$this->setBlock($out, $wx, $gy, $wz, Block::PRISMARINE, 0);
			}
		}

		// Front colonnade pillars at South (-Z, lz = 1) + Wing walls
		for($lx = 2; $lx <= $w - 3; $lx += 4){
			for($ly = 1; $ly <= 6; ++$ly){
				$this->setBlock($out, $ox + $lx, $gy + $ly, $oz + 1, Block::PRISMARINE, 2);
			}
			$this->setBlock($out, $ox + $lx, $gy + 7, $oz + 1, Block::SEA_LANTERN, 0);
		}

		// Stepped Prismarine pyramid body (ly = 1..15)
		for($ly = 1; $ly <= 15; ++$ly){
			$ins = 1 + (int) (($ly - 1) / 2);
			if($ins >= 10){
				break;
			}
			for($lx = $ins; $lx < $w - $ins; ++$lx){
				for($lz = $ins; $lz < $d - $ins; ++$lz){
					$wx = $ox + $lx;
					$wz = $oz + $lz;
					if(!$out->contains($wx, $wz)){
						continue;
					}
					$isWall = ($lx === $ins || $lx === $w - 1 - $ins || $lz === $ins || $lz === $d - 1 - $ins);
					$isArch = ($lz === $ins && $lx >= 10 && $lx <= 12 && $ly <= 4);
					$isCorner = (($lx === $ins || $lx === $w - 1 - $ins) && ($lz === $ins || $lz === $d - 1 - $ins));

					if($isArch){
						$this->setBlock($out, $wx, $gy + $ly, $wz, Block::STILL_WATER, 0);
					}elseif($isWall || $ly === 15){
						$meta = $isCorner ? 1 : (($ly % 3 === 0) ? 2 : 0);
						$this->setBlock($out, $wx, $gy + $ly, $wz, ($isCorner && $ly === 4) ? Block::SEA_LANTERN : Block::PRISMARINE, $meta);
					}else{
						$this->setBlock($out, $wx, $gy + $ly, $wz, Block::STILL_WATER, 0);
					}
				}
			}
		}

		// Crown Sea Lantern + Dark Prismarine trim
		for($lx = 10; $lx <= 12; ++$lx){
			for($lz = 10; $lz <= 12; ++$lz){
				$this->setBlock($out, $ox + $lx, $gy + 15, $oz + $lz, ($lx === 11 && $lz === 11) ? Block::SEA_LANTERN : Block::PRISMARINE, 1);
			}
		}

		// Central Dark Prismarine Treasure Chamber containing 8 Gold Blocks + Wet Sponge alcove
		for($lx = 9; $lx <= 13; ++$lx){
			for($lz = 9; $lz <= 13; ++$lz){
				for($ly = 2; $ly <= 6; ++$ly){
					$wall = ($lx === 9 || $lx === 13 || $lz === 9 || $lz === 13 || $ly === 2 || $ly === 6);
					if($wall){
						$lantern = (($lx === 11 || $lz === 11) && $ly === 4 && ($lx === 9 || $lx === 13 || $lz === 9 || $lz === 13));
						$this->setBlock($out, $ox + $lx, $gy + $ly, $oz + $lz, $lantern ? Block::SEA_LANTERN : Block::PRISMARINE, 1);
					}elseif($lx >= 10 && $lx <= 11 && $lz >= 10 && $lz <= 11 && ($ly === 3 || $ly === 4)){
						$this->setBlock($out, $ox + $lx, $gy + $ly, $oz + $lz, Block::GOLD_BLOCK, 0);
					}elseif($lx === 12 && $lz === 12 && $ly === 3){
						$this->setBlock($out, $ox + $lx, $gy + $ly, $oz + $lz, Block::SPONGE, 1);
					}
				}
			}
		}
	}

	/**
	 * Sunken Wooden Shipwreck (7x17) resting on seabed with masts, cabin & 2 loot chests.
	 */
	private function tryShipwreck(ClippedChunkManager $out, ChunkManager $level, int $chunkX, int $chunkZ, int $seed, ?Normal $gen) : void{
		$w = 7;
		$d = 17;
		$spot = $this->findValidatedSpot(
			$level, $chunkX, $chunkZ, $seed, $gen,
			"shipwreck", 14, 85, 0xE1F2A3,
			$w, $d, 4, 0, [Biome::OCEAN => true], 6, 36, 56, true, false, 2, 14
		);
		if($spot === null){
			return;
		}
		[, $ox, $oz, $gy] = $spot;
		$gy = max(36, $gy);

		// Wooden galleon hull (Spruce + Dark Oak ribs)
		for($lz = 0; $lz < $d; ++$lz){
			$halfW = ($lz <= 2 || $lz >= 14) ? 1 : (($lz === 3 || $lz === 13) ? 2 : 3);
			for($lx = 3 - $halfW; $lx <= 3 + $halfW; ++$lx){
				$wx = $ox + $lx;
				$wz = $oz + $lz;
				if(!$out->contains($wx, $wz)){
					continue;
				}
				$this->groundColumn($out, $wx, $gy, $wz, Block::GRAVEL, 0, 4);
				$this->setBlock($out, $wx, $gy, $wz, Block::PLANKS, 1);
				$isSide = ($lx === 3 - $halfW || $lx === 3 + $halfW || $lz === 0 || $lz === $d - 1);
				$wallTop = ($lz >= 11) ? 4 : 3;
				for($ly = 1; $ly <= $wallTop; ++$ly){
					if($isSide){
						$id = ($ly === $wallTop) ? Block::PLANKS : Block::LOG;
						$meta = ($id === Block::LOG) ? 1 : 5;
						$this->setBlock($out, $wx, $gy + $ly, $wz, $id, $meta);
					}elseif($ly === 2 && $lz >= 12){
						$this->setBlock($out, $wx, $gy + $ly, $wz, Block::PLANKS, 0); // Aft quarterdeck floor
					}elseif($ly === 4 && $lz >= 12){
						$this->setBlock($out, $wx, $gy + $ly, $wz, Block::PLANKS, 5); // Cabin roof
					}else{
						$this->setBlock($out, $wx, $gy + $ly, $wz, Block::STILL_WATER, 0);
					}
				}
			}
		}
		// Bowsprit & broken mainmast + wool sails (clamped below Y=61 underwater or emerging cleanly)
		for($my = 1; $my <= 10; ++$my){
			$this->setBlock($out, $ox + 3, $gy + $my, $oz + 7, Block::LOG, 1);
		}
		for($dx = -2; $dx <= 2; ++$dx){
			for($sy = 6; $sy <= 9; ++$sy){
				if($gy + $sy <= 61){
					$this->setBlock($out, $ox + 3 + $dx, $gy + $sy, $oz + 8, Block::WOOL, 0);
				}
			}
		}
		// Supply & Captain's Treasure Chests
		$this->setBlock($out, $ox + 3, $gy + 1, $oz + 5, Block::CHEST, 3);
		$this->setBlock($out, $ox + 3, $gy + 3, $oz + 14, Block::CHEST, 2);
	}

	/**
	 * Submerged Stone Brick Ocean Ruins (7x7) with Magma, Sea Lantern & buried Chest.
	 */
	private function tryOceanRuins(ClippedChunkManager $out, ChunkManager $level, int $chunkX, int $chunkZ, int $seed, ?Normal $gen) : void{
		$spot = $this->findValidatedSpot(
			$level, $chunkX, $chunkZ, $seed, $gen,
			"ocean-ruins", 12, 80, 0xF2A3B4,
			7, 7, 4, 4, [Biome::OCEAN => true], 4, 36, 58, true, false, 1, 14
		);
		if($spot === null){
			return;
		}
		[$h, $ox, $oz, $gy] = $spot;
		for($lx = 0; $lx < 7; ++$lx){
			for($lz = 0; $lz < 7; ++$lz){
				$wx = $ox + $lx;
				$wz = $oz + $lz;
				if(!$out->contains($wx, $wz)){
					continue;
				}
				$this->groundColumn($out, $wx, $gy, $wz, Block::GRAVEL, 0, 3);
				$mh = abs($wx * 11 + $wz * 19 + $h);
				$isWall = ($lx === 0 || $lx === 6 || $lz === 0 || $lz === 6);
				$this->setBlock($out, $wx, $gy, $wz, ($mh % 5 === 0) ? Block::MAGMA : Block::STONE_BRICK, ($mh % 3));
				if($isWall && !($lx === 3 && $lz === 0)){
					$wh = 1 + ($mh % 3);
					for($ly = 1; $ly <= $wh; ++$ly){
						$this->setBlock($out, $wx, $gy + $ly, $wz, Block::STONE_BRICK, ($ly + $mh) % 3);
					}
				}
			}
		}
		$this->setBlock($out, $ox + 3, $gy + 2, $oz + 3, Block::SEA_LANTERN, 0);
		$this->setBlock($out, $ox + 5, $gy, $oz + 5, Block::CHEST, 2);
	}

	/**
	 * Overworld Ruined Nether Portal (9x9) with Netherrack sprawl, Gold Block, Crying Obsidian & Chest.
	 */
	private function tryRuinedPortal(ClippedChunkManager $out, ChunkManager $level, int $chunkX, int $chunkZ, int $seed, ?Normal $gen) : void{
		$land = [
			Biome::PLAINS => true, Biome::DESERT => true, Biome::FOREST => true,
			Biome::BIRCH_FOREST => true, Biome::TAIGA => true, Biome::SWAMP => true,
			Biome::SMALL_MOUNTAINS => true, Biome::ICE_PLAINS => true,
		];
		$spot = $this->findValidatedSpot(
			$level, $chunkX, $chunkZ, $seed, $gen,
			"ruined-portal", 14, 80, 0x0D1E2F,
			9, 9, 4, 4, $land, 4, 63, 88, false, true, 1, 14
		);
		if($spot === null){
			return;
		}
		[$h, $ox, $oz, $gy] = $spot;
		$cx = $ox + 4;
		$cz = $oz + 4;
		$this->clearVegetatedSpace($out, $ox, $gy + 1, $oz, 9, 8, 9);

		// Netherrack & Magma crater patch
		for($dx = -4; $dx <= 4; ++$dx){
			for($dz = -4; $dz <= 4; ++$dz){
				$dist = sqrt($dx * $dx + $dz * $dz);
				if($dist <= 3.9){
					$wx = $cx + $dx;
					$wz = $cz + $dz;
					$mh = abs($wx * 13 + $wz * 29 + $h);
					$this->groundColumn($out, $wx, $gy, $wz, Block::NETHERRACK, 0, 3);
					$id = ($mh % 7 === 0) ? Block::MAGMA : Block::NETHERRACK;
					$this->setBlock($out, $wx, $gy, $wz, $id, 0);
				}
			}
		}

		// Stone brick altar apron & weathered Obsidian / Crying Obsidian portal frame
		for($lx = -2; $lx <= 2; ++$lx){
			$this->setBlock($out, $cx + $lx, $gy + 1, $cz, ($lx >= -1 && $lx <= 1) ? Block::OBSIDIAN : Block::STONE_BRICK, 2);
		}
		// Left pillar (cx - 2) height 5 + right broken pillar (cx + 2) height 3
		for($ly = 1; $ly <= 5; ++$ly){
			$id = (($ly === 3 || $ly === 5) && ($h & 1) === 0) ? Block::CRYING_OBSIDIAN : Block::OBSIDIAN;
			$this->setBlock($out, $cx - 2, $gy + $ly, $cz, $id, 0);
		}
		for($ly = 1; $ly <= 3; ++$ly){
			$id = ($ly === 3) ? Block::CRYING_OBSIDIAN : Block::OBSIDIAN;
			$this->setBlock($out, $cx + 2, $gy + $ly, $cz, $id, 0);
		}
		// Broken lintel & Gold Block crown
		$this->setBlock($out, $cx - 1, $gy + 5, $cz, Block::OBSIDIAN, 0);
		$this->setBlock($out, $cx, $gy + 5, $cz, Block::GOLD_BLOCK, 0);
		$this->setBlock($out, $cx + 2, $gy + 1, $cz + 2, Block::CHEST, 2);
		$this->setBlock($out, $cx - 2, $gy + 1, $cz + 2, Block::IRON_BARS, 0);
		$this->setBlock($out, $cx - 2, $gy + 2, $cz + 2, Block::STONE_BRICK, 1);
	}

	/**
	 * Underground Bone Block Fossil Ribcage (Y = 36..50 in Desert & Swamp).
	 */
	private function tryFossil(ClippedChunkManager $out, ChunkManager $level, int $chunkX, int $chunkZ, int $seed, ?Normal $gen) : void{
		$spot = $this->findValidatedSpot(
			$level, $chunkX, $chunkZ, $seed, $gen,
			"fossil", 16, 75, 0x1E2F40,
			9, 11, 4, 3, [Biome::DESERT => true, Biome::SWAMP => true, Biome::PLAINS => true], 12, 56, 94, false, false, 1, 14
		);
		if($spot === null){
			return;
		}
		[$h, $ox, $oz] = $spot;
		$cx = $ox + 4;
		$cz = $oz + 5;
		$fy = 36 + (abs($h >> 14) % 13);
		// Spine along Z (dz = -4..4) + 4 arched ribcage rings
		for($dz = -4; $dz <= 4; ++$dz){
			$this->setBlock($out, $cx, $fy + 4, $cz + $dz, Block::BONE_BLOCK, 8);
			if(abs($dz) % 2 === 0){
				foreach([-3, 3] as $side){
					$sign = $side < 0 ? -1 : 1;
					$this->setBlock($out, $cx + $sign * 3, $fy + 1, $cz + $dz, Block::BONE_BLOCK, 0);
					$this->setBlock($out, $cx + $sign * 3, $fy + 2, $cz + $dz, Block::BONE_BLOCK, 0);
					$this->setBlock($out, $cx + $sign * 2, $fy + 3, $cz + $dz, Block::BONE_BLOCK, 4);
					$this->setBlock($out, $cx + $sign * 1, $fy + 4, $cz + $dz, Block::BONE_BLOCK, 4);
				}
			}
			// Hollow inside ribcage with scattered coal/diamond ore fossils
			for($dx = -2; $dx <= 2; ++$dx){
				for($ly = 0; $ly <= 3; ++$ly){
					if($ly === 0 && $dx === 0 && $dz === 0){
						$this->setBlock($out, $cx, $fy, $cz, Block::DIAMOND_ORE, 0);
					}elseif($ly === 1 && abs($dx) <= 1 && abs($dz) <= 1 && (abs($dx + $dz) & 1) === 1){
						$this->setBlock($out, $cx + $dx, $fy + $ly, $cz + $dz, Block::COAL_ORE, 0);
					}else{
						$this->setBlock($out, $cx + $dx, $fy + $ly, $cz + $dz, Block::AIR, 0);
					}
				}
			}
		}
	}
}
