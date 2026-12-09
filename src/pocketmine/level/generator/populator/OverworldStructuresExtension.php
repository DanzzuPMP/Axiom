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
use function sin;
use function sqrt;

/**
 * Mid-era vanilla Overworld structures (Jungle Temple, Pillager Outpost,
 * Woodland Mansion, Ocean Monument, Shipwreck, Ocean Ruins, Ruined Portal,
 * and Underground Fossil), sharing StructurePopulator's chunk-clipped primitives.
 */
trait OverworldStructuresExtension{

	/** @var array<string, mixed> */
	private static array $anchorCache = [];

	/** @var array<string, mixed> */
	private static array $higherProbeCache = [];

	/**
	 * Priority hierarchy for cross-structure separation:
	 * Higher-priority (smaller index) structures claim regions first; lower-priority structures
	 * probe alternate spots within their region if they fall within minSepChunks of another landmark.
	 * [key => [priority, defRegion, defChance, salt, minSepChunks]]
	 */
	private const LANDMARK_SETS = [
		"woodland-mansion" => [1, 56, 75, 0xC7D8E9, 16],
		"pillager-outpost" => [3, 30, 75, 0xB4C5D6, 14],
		"igloo"            => [6, 28, 80, 0x44D8E9, 12],
		"lighthouse"       => [8, 34, 60, 0x714740, 10],
		"ruined-portal"    => [9, 26, 75, 0x0D1E2F, 12],
		"shipwreck"        => [10, 22, 75, 0xE1F2A3, 10],
	];

	private static function regionMargin(int $region) : int{
		return min(10, max(5, (int) ($region / 4)));
	}

	private function isTooCloseToOtherLandmarks(int $ccx, int $ccz, int $seed, string $selfKey, ?ChunkManager $level = null, ?Normal $gen = null) : bool{
		$selfMeta = self::LANDMARK_SETS[$selfKey] ?? null;
		if($selfMeta === null){
			return false;
		}
		[$selfPrio, , , , $selfSep] = $selfMeta;

		foreach(self::LANDMARK_SETS as $otherKey => [$otherPrio, $defRegion, $defChance, $otherSalt, $otherSep]){
			if($otherKey === $selfKey || $otherPrio >= $selfPrio){
				continue;
			}
			[$enabled, $region, $chance] = $this->resolveStructureRule($otherKey, $defRegion, $defChance);
			if(!$enabled){
				continue;
			}
			$minDist = max($selfSep, $otherSep);
			$rx = self::floorDiv($ccx, $region);
			$rz = self::floorDiv($ccz, $region);
			$margin = self::regionMargin($region);
			$span = max(1, $region - $margin * 2);

			for($drx = -1; $drx <= 1; ++$drx){
				for($drz = -1; $drz <= 1; ++$drz){
					$orx = $rx + $drx;
					$orz = $rz + $drz;
					$minBoxX = $orx * $region + $margin;
					$maxBoxX = $minBoxX + $span - 1;
					$minBoxZ = $orz * $region + $margin;
					$maxBoxZ = $minBoxZ + $span - 1;
					if($ccx + $minDist < $minBoxX || $ccx - $minDist > $maxBoxX || $ccz + $minDist < $minBoxZ || $ccz - $minDist > $maxBoxZ){
						continue;
					}
					$oh = self::regionHash($orx, $orz, $seed, $otherSalt);
					if((abs($oh >> 19) % 100) >= $chance){
						continue;
					}
					$cachePrefix = "$seed:$otherSalt:$region:$chance:$orx:$orz";
					$cached = self::$anchorCache[$cachePrefix] ?? null;
					if(is_array($cached)){
						if(abs($ccx - $cached[1]) <= $minDist && abs($ccz - $cached[2]) <= $minDist){
							return true;
						}
						continue;
					}
					// Deterministic multi-probe fallback when neighboring region wasn't cached in this worker thread yet
					if($gen !== null && $level !== null){
						if(!isset(self::$higherProbeCache[$cachePrefix])){
							$pts = [];
							for($p = 0; $p < 6; ++$p){
								$ph = $p === 0 ? $oh : self::regionHash($orx + $p * 17, $orz - $p * 31, $seed, $otherSalt ^ ($p * 0x9E3779));
								$pts[] = [
									$orx * $region + $margin + (abs($ph) % $span),
									$orz * $region + $margin + (abs($ph >> 8) % $span),
								];
							}
							if(count(self::$higherProbeCache) > 1024){
								self::$higherProbeCache = [];
							}
							self::$higherProbeCache[$cachePrefix] = $pts;
						}
						foreach(self::$higherProbeCache[$cachePrefix] as [$ocx, $ocz]){
							if(abs($ccx - $ocx) <= $minDist && abs($ccz - $ocz) <= $minDist){
								return true;
							}
						}
					}else{
						$ocx = $orx * $region + $margin + (abs($oh) % $span);
						$ocz = $orz * $region + $margin + (abs($oh >> 8) % $span);
						if(abs($ccx - $ocx) <= $minDist && abs($ccz - $ocz) <= $minDist){
							return true;
						}
					}
				}
			}
		}
		return false;
	}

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
		bool $allowWater = false, bool $skipNearVillage = true, int $chunkRadius = 2, int $maxProbes = 16, int $clipPad = 0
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
			$margin = self::regionMargin($region);
			$span = max(1, $region - $margin * 2);
			$probes = $gen !== null ? $maxProbes : 1;

			for($p = 0; $p < $probes; ++$p){
				$ph = $p === 0 ? $h : self::regionHash($rx + $p * 17, $rz - $p * 31, $seed, $salt ^ ($p * 0x9E3779));
				$ccx = $rx * $region + $margin + (abs($ph) % $span);
				$ccz = $rz * $region + $margin + (abs($ph >> 8) % $span);

				if($skipNearVillage && VillagePopulator::hasVillageInRegion($ccx, $ccz, $seed, $this->config, 5)){
					continue;
				}
				if($this->isTooCloseToOtherLandmarks($ccx, $ccz, $seed, $key, $level, $gen)){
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
		if(!$this->overlapsChunk($ox - $clipPad, $oz - $clipPad, $w + $clipPad * 2, $d + $clipPad * 2, $chunkX, $chunkZ)){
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
		$margin = self::regionMargin($region);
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
			"jungle-temple", 30, 80, 0xA1B2C3,
			$w, $d, 1, 1, $allowed, 5, 64, 88, false, true, 2, 20, 1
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
	 * Official Mojang Pillager Outpost: Watchtower (15x21x15) + auxiliary Tents, Cage, Logs & Targets.
	 */
	private function tryPillagerOutpost(ClippedChunkManager $out, ChunkManager $level, int $chunkX, int $chunkZ, int $seed, ?Normal $gen) : void{
		$allowed = [Biome::PLAINS => true, Biome::DESERT => true, Biome::TAIGA => true, Biome::ICE_PLAINS => true, Biome::FOREST => true, Biome::BIRCH_FOREST => true];
		$spot = $this->findValidatedSpot(
			$level, $chunkX, $chunkZ, $seed, $gen,
			"pillager-outpost", 30, 75, 0xB4C5D6,
			15, 15, 0, 0, $allowed, 5, 64, 86, false, true, 3, 16, 10
		);
		if($spot === null){
			return;
		}
		[$h, $ox, $oz, $gy] = $spot;
		$rot = abs($h >> 4) & 3;
		$tx = $ox;
		$tz = $oz;
		$this->clearVegetatedSpace($out, $tx - 10, $gy, $tz - 10, 35, 25, 35);

		// Grounded cobblestone/grass earthwork apron under 15x15 watchtower base so slopes never float
		for($lx = 0; $lx < 15; ++$lx){
			for($lz = 0; $lz < 15; ++$lz){
				$this->groundColumn($out, $tx + $lx, $gy, $tz + $lz, Block::COBBLESTONE, 0, 8);
			}
		}

		$towerTpl = ((abs($h >> 7) % 3) === 0) ? "pillager_outpost/watchtower_overgrown" : "pillager_outpost/watchtower";
		VanillaNbtStructure::place($out, $towerTpl, $tx, $gy, $tz, $rot, false, $h);

		// Auxiliary outpost features grounded neatly around watchtower perimeter
		$extras = [
			["pillager_outpost/feature_tent1", -9, 2],
			["pillager_outpost/feature_cage1", 17, 1],
			["pillager_outpost/feature_logs", 3, -9],
			["pillager_outpost/feature_targets", 5, 17],
		];
		foreach($extras as $idx => [$tpl, $dx, $dz]){
			$fx = $tx + $dx;
			$fz = $tz + $dz;
			$sz = VanillaNbtStructure::getRotatedSize($tpl, ($rot + $idx) & 3);
			if($sz === null){
				continue;
			}
			[$sy,] = $this->sampleSurface($level, $fx + (int) ($sz[0] / 2), $fz + (int) ($sz[2] / 2), $gen);
			if($sy < 63 || $sy > 90){
				continue;
			}
			for($lx = 0; $lx < $sz[0]; ++$lx){
				for($lz = 0; $lz < $sz[2]; ++$lz){
					$this->groundColumn($out, $fx + $lx, $sy, $fz + $lz, Block::DIRT, 0, 5);
				}
			}
			VanillaNbtStructure::place($out, $tpl, $fx, $sy, $fz, ($rot + $idx) & 3, false, $h + $idx);
		}
	}

	/**
	 * Authentic Modular Mojang Woodland Mansion assembled from official woodland_mansion/*.nbt rooms,
	 * grand entrance foyer, staircase, exterior dark oak facade walls & pitched roof.
	 */
	private function tryWoodlandMansion(ClippedChunkManager $out, ChunkManager $level, int $chunkX, int $chunkZ, int $seed, ?Normal $gen) : void{
		$w = 29;
		$d = 25;
		$allowed = [Biome::FOREST => true, Biome::BIRCH_FOREST => true, Biome::TAIGA => true];
		$spot = $this->findValidatedSpot(
			$level, $chunkX, $chunkZ, $seed, $gen,
			"woodland-mansion", 56, 75, 0xC7D8E9,
			$w, $d, -6, -4, $allowed, 6, 64, 86, false, true, 3, 20, 2
		);
		if($spot === null){
			return;
		}
		[$h, $ox, $oz, $gy] = $spot;

		$this->clearVegetatedSpace($out, $ox - 1, $gy, $oz - 1, $w + 2, 24, $d + 2);

		// 1. Solid Cobblestone foundation skirt (0..23 x 0..23 core + front steps porch 24..28)
		for($lx = 0; $lx < 24; ++$lx){
			for($lz = 0; $lz < 24; ++$lz){
				$wx = $ox + $lx;
				$wz = $oz + $lz;
				if($out->contains($wx, $wz)){
					$this->groundColumn($out, $wx, $gy, $wz, Block::COBBLESTONE, 0, 12);
					$this->setBlock($out, $wx, $gy, $wz, Block::COBBLESTONE, 0);
				}
			}
		}

		// 2. Floor 1 (y = gy) & Floor 2 (y = gy + 8) Mojang interior rooms on 8x8 cell grid
		// Cells (1..2, 0..1) + front porch = entrance.nbt (21x19x16)
		VanillaNbtStructure::place($out, "woodland_mansion/entrance", $ox + 8, $gy, $oz, 0, true, $h);

		// Floor 1 West wing (0, 0..1 -> [ox+1..ox+7, oz+1..oz+15]): 1x2 dining/hallway room
		$r1x2a = ["woodland_mansion/1x2_a1", "woodland_mansion/1x2_a3", "woodland_mansion/1x2_a6", "woodland_mansion/1x2_s1"];
		VanillaNbtStructure::place($out, $r1x2a[abs($h) % count($r1x2a)], $ox + 1, $gy, $oz + 1, 0, true, $h);

		// Floor 1 & 2 South wing (0..1, 2 -> [ox+1..ox+15, oz+17..oz+23]): grand staircase connecting floors!
		VanillaNbtStructure::place($out, "woodland_mansion/1x2_c_stairs", $ox + 1, $gy, $oz + 16, 3, true, $h);

		// Floor 1 South-East corner (2, 2 -> [ox+17..ox+23, oz+17..oz+23]): library / altar / bedroom
		$r1x1a = ["woodland_mansion/1x1_a1", "woodland_mansion/1x1_a2", "woodland_mansion/1x1_a4", "woodland_mansion/1x1_as1"];
		VanillaNbtStructure::place($out, $r1x1a[abs($h >> 5) % count($r1x1a)], $ox + 16, $gy, $oz + 16, 0, true, $h);

		// Floor 2 West wing (0, 0..1 @ y=gy+8): upper library/bedroom
		$r1x2b = ["woodland_mansion/1x2_b1", "woodland_mansion/1x2_b2", "woodland_mansion/1x2_b3", "woodland_mansion/1x2_s2"];
		VanillaNbtStructure::place($out, $r1x2b[abs($h >> 9) % count($r1x2b)], $ox + 1, $gy + 8, $oz + 1, 0, true, $h);

		// Floor 2 South-East wing (2, 2 @ y=gy+8)
		$r1x1b = ["woodland_mansion/1x1_b1", "woodland_mansion/1x1_b2", "woodland_mansion/1x1_b4"];
		VanillaNbtStructure::place($out, $r1x1b[abs($h >> 12) % count($r1x1b)], $ox + 16, $gy + 8, $oz + 16, 0, true, $h);

		// Interior dividers between Floor 1 & 2 rooms along z=16 & x=16
		VanillaNbtStructure::place($out, "woodland_mansion/indoors_door_1", $ox + 15, $gy, $oz + 16, 0, false, $h);
		VanillaNbtStructure::place($out, "woodland_mansion/indoors_wall_1", $ox, $gy, $oz + 15, 1, false, $h);

		// 3. Exterior Perimeter Dark Oak & Cobblestone Walls around non-entrance edges (floors 1 & 2)
		foreach([$gy, $gy + 8] as $fy){
			// West facade (-X edge, x=0): z=0, 8, 16
			foreach([0, 8, 16] as $zOff){
				VanillaNbtStructure::place($out, $zOff === 8 ? "woodland_mansion/wall_window" : "woodland_mansion/wall_flat", $ox, $fy, $oz + $zOff, 0, false, $h);
			}
			// North facade (-Z edge, z=0): x=0, 8, 16
			foreach([0, 8, 16] as $xOff){
				if($fy === $gy && $xOff === 16){
					continue; // Covered by entrance porch
				}
				VanillaNbtStructure::place($out, $xOff === 8 ? "woodland_mansion/wall_window" : "woodland_mansion/wall_flat", $ox + $xOff, $fy, $oz, 3, false, $h);
			}
			// South facade (+Z edge, z=22..23): x=0, 8, 16
			foreach([0, 8, 16] as $xOff){
				VanillaNbtStructure::place($out, $xOff === 8 ? "woodland_mansion/wall_window" : "woodland_mansion/wall_flat", $ox + $xOff, $fy, $oz + 22, 1, false, $h);
			}
			// East rear facade (+X edge, x=22..23) at z=16 (z=0..15 is entrance front)
			VanillaNbtStructure::place($out, "woodland_mansion/wall_window", $ox + 22, $fy, $oz + 16, 2, false, $h);
		}

		// 4. Pitched Dark Oak Roof & Attic (y = gy + 16 .. gy + 21) over 24x24 core
		for($tier = 0; $tier <= 5; ++$tier){
			$ry = $gy + 16 + $tier;
			for($lx = $tier; $lx < 24 - $tier; ++$lx){
				for($lz = $tier; $lz < 24 - $tier; ++$lz){
					// Preserve entrance front gable opening where entrance.nbt already reaches y=gy+18
					if($lx >= 15 && $lz >= 4 && $lz <= 11 && $ry <= $gy + 18){
						continue;
					}
					$isEdge = ($lx === $tier || $lx === 23 - $tier || $lz === $tier || $lz === 23 - $tier);
					if($tier === 0){
						$this->setBlock($out, $ox + $lx, $ry, $oz + $lz, Block::PLANKS, 5);
					}elseif($isEdge || $tier === 5){
						$id = ($tier === 5) ? Block::COBBLESTONE : Block::PLANKS;
						$this->setBlock($out, $ox + $lx, $ry, $oz + $lz, $id, $id === Block::PLANKS ? 5 : 0);
					}
				}
			}
		}

		// Guarantee an Enchanting Table + Loot Chest inside Floor 2 altar/library room (cell 2,2)
		$this->setBlock($out, $ox + 19, $gy + 9, $oz + 19, Block::ENCHANTING_TABLE, 0);
		$this->setBlock($out, $ox + 18, $gy + 9, $oz + 21, Block::CHEST, 2);
	}

	/**
	 * Ocean Monument (23x23 Prismarine monument submerged in Deep Ocean, 8 Gold Blocks inside central vault).
	 */
	private function tryOceanMonument(ClippedChunkManager $out, ChunkManager $level, int $chunkX, int $chunkZ, int $seed, ?Normal $gen) : void{
		$w = 23;
		$d = 23;
		$spot = $this->findValidatedSpot(
			$level, $chunkX, $chunkZ, $seed, $gen,
			"ocean-monument", 34, 75, 0xD8E9FA,
			$w, $d, -3, -3, [Biome::OCEAN => true], 7, 36, 54, true, false, 2, 16, 1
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
	 * Official Mojang Sunken Shipwreck (shipwreck/*.nbt variants, mast/full/sideways/upsidedown).
	 */
	private function tryShipwreck(ClippedChunkManager $out, ChunkManager $level, int $chunkX, int $chunkZ, int $seed, ?Normal $gen) : void{
		$tpls = [
			"shipwreck/with_mast",
			"shipwreck/with_mast_degraded",
			"shipwreck/rightsideup_full",
			"shipwreck/rightsideup_full_degraded",
			"shipwreck/sideways_full",
			"shipwreck/upsidedown_full",
			"shipwreck/rightsideup_fronthalf",
			"shipwreck/rightsideup_backhalf",
		];
		$spot = $this->findValidatedSpot(
			$level, $chunkX, $chunkZ, $seed, $gen,
			"shipwreck", 22, 75, 0xE1F2A3,
			24, 24, -4, -4, [Biome::OCEAN => true], 7, 36, 55, true, false, 3, 14, 4
		);
		if($spot === null){
			return;
		}
		[$h, $ox, $oz, $gy] = $spot;
		$gy = max(36, $gy - 1);
		$tpl = $tpls[abs($h >> 3) % count($tpls)];
		$rot = abs($h >> 6) & 3;
		$sz = VanillaNbtStructure::getRotatedSize($tpl, $rot) ?? [9, 9, 24];

		for($lx = 0; $lx < $sz[0]; ++$lx){
			for($lz = 0; $lz < $sz[2]; ++$lz){
				$this->groundColumn($out, $ox + $lx, $gy, $oz + $lz, Block::GRAVEL, 0, 4);
			}
		}
		VanillaNbtStructure::place($out, $tpl, $ox, $gy, $oz, $rot, false, $h, true);
	}

	/**
	 * Official Mojang Submerged Ocean Ruins (underwater_ruin/*.nbt brick/cracked/mossy/warm ruins).
	 */
	private function tryOceanRuins(ClippedChunkManager $out, ChunkManager $level, int $chunkX, int $chunkZ, int $seed, ?Normal $gen) : void{
		$small = [
			"underwater_ruin/brick_1", "underwater_ruin/brick_2", "underwater_ruin/brick_3",
			"underwater_ruin/cracked_1", "underwater_ruin/cracked_2", "underwater_ruin/mossy_1",
			"underwater_ruin/mossy_2", "underwater_ruin/warm_4", "underwater_ruin/warm_5",
			"underwater_ruin/big_brick_1", "underwater_ruin/big_mossy_1", "underwater_ruin/big_warm_4",
		];
		$spot = $this->findValidatedSpot(
			$level, $chunkX, $chunkZ, $seed, $gen,
			"ocean-ruins", 18, 70, 0xF2A3B4,
			16, 16, 0, 0, [Biome::OCEAN => true], 5, 36, 57, true, false, 2, 14, 1
		);
		if($spot === null){
			return;
		}
		[$h, $ox, $oz, $gy] = $spot;
		$tpl = $small[abs($h >> 4) % count($small)];
		$rot = abs($h >> 7) & 3;
		$sz = VanillaNbtStructure::getRotatedSize($tpl, $rot) ?? [7, 7, 7];

		for($lx = 0; $lx < $sz[0]; ++$lx){
			for($lz = 0; $lz < $sz[2]; ++$lz){
				$this->groundColumn($out, $ox + $lx, $gy, $oz + $lz, Block::GRAVEL, 0, 3);
			}
		}
		VanillaNbtStructure::place($out, $tpl, $ox, $gy, $oz, $rot, false, $h, true);
	}

	/**
	 * Official Mojang Ruined Nether Portals (ruined_portal/portal_1..10 & rare giant_portal_1..3).
	 */
	private function tryRuinedPortal(ClippedChunkManager $out, ChunkManager $level, int $chunkX, int $chunkZ, int $seed, ?Normal $gen) : void{
		$land = [
			Biome::PLAINS => true, Biome::DESERT => true, Biome::FOREST => true,
			Biome::BIRCH_FOREST => true, Biome::TAIGA => true, Biome::SWAMP => true,
			Biome::SMALL_MOUNTAINS => true, Biome::ICE_PLAINS => true,
		];
		$spot = $this->findValidatedSpot(
			$level, $chunkX, $chunkZ, $seed, $gen,
			"ruined-portal", 26, 75, 0x0D1E2F,
			16, 16, 0, 0, $land, 5, 63, 86, false, true, 2, 14, 1
		);
		if($spot === null){
			return;
		}
		[$h, $ox, $oz, $gy] = $spot;
		$isGiant = (abs($h >> 14) % 7) === 0;
		$tpl = $isGiant
			? "ruined_portal/giant_portal_" . (1 + (abs($h) % 3))
			: "ruined_portal/portal_" . (1 + (abs($h) % 10));
		$rot = abs($h >> 5) & 3;
		$sz = VanillaNbtStructure::getRotatedSize($tpl, $rot) ?? [9, 9, 9];

		$this->clearVegetatedSpace($out, $ox, $gy + 1, $oz, $sz[0], $sz[1], $sz[2]);
		for($lx = 0; $lx < $sz[0]; ++$lx){
			for($lz = 0; $lz < $sz[2]; ++$lz){
				$this->groundColumn($out, $ox + $lx, $gy, $oz + $lz, Block::NETHERRACK, 0, 5);
			}
		}
		VanillaNbtStructure::place($out, $tpl, $ox, $gy - 1, $oz, $rot, false, $h);
	}

	/**
	 * Official Mojang Underground Fossils (fossil/skull_1..4 & spine_1..4 with coal ore variants).
	 */
	private function tryFossil(ClippedChunkManager $out, ChunkManager $level, int $chunkX, int $chunkZ, int $seed, ?Normal $gen) : void{
		$spot = $this->findValidatedSpot(
			$level, $chunkX, $chunkZ, $seed, $gen,
			"fossil", 22, 65, 0x1E2F40,
			13, 13, 1, 1, [Biome::DESERT => true, Biome::SWAMP => true, Biome::PLAINS => true], 12, 56, 94, false, false, 2, 14
		);
		if($spot === null){
			return;
		}
		[$h, $ox, $oz] = $spot;
		$templates = [
			"fossil/skull_1", "fossil/skull_2", "fossil/skull_3", "fossil/skull_4",
			"fossil/spine_1", "fossil/spine_2", "fossil/spine_3", "fossil/spine_4",
		];
		$tpl = $templates[abs($h >> 11) % count($templates)];
		$fy = 32 + (abs($h >> 14) % 15);
		$rot = abs($h >> 5) & 3;
		VanillaNbtStructure::place($out, $tpl, $ox, $fy, $oz, $rot, false, $h);
	}

	/**
	 * Custom Axiom Overworld Coastal Lighthouse (`axiom/lighthouse.nbt`, 19x35x19).
	 * Spawns exclusively in worldgen.mode = "axiom" along true ocean beach edges, facing inland,
	 * with a meandering sand + gravel footpath leading from the entrance toward the coast shore.
	 */
	private function tryLighthouse(ClippedChunkManager $out, ChunkManager $level, int $chunkX, int $chunkZ, int $seed, ?Normal $gen) : void{
		if($gen === null || $gen->getWorldgenMode() !== "axiom"){
			return;
		}
		[$enabled, $region, $chance] = $this->resolveStructureRule("lighthouse", 34, 60);
		if(!$enabled){
			return;
		}

		$rx = self::floorDiv($chunkX, $region);
		$rz = self::floorDiv($chunkZ, $region);
		$salt = 0x714740;
		$h = self::regionHash($rx, $rz, $seed, $salt);
		if((abs($h >> 19) % 100) >= $chance){
			return;
		}

		$cacheKey = "$seed:$salt:$region:$chance:$rx:$rz";
		if(isset(self::$anchorCache[$cacheKey])){
			$winner = self::$anchorCache[$cacheKey];
		}else{
			$winner = false;
			$margin = 7;
			$span = max(1, $region - $margin * 2);
			$dirs = [
				0 => [0, -1], // North (-Z)
				1 => [1, 0],  // East  (+X)
				2 => [0, 1],  // South (+Z)
				3 => [-1, 0], // West  (-X)
			];

			// Scan systematic 3-chunk grid points inside region so coastlines are reliably found without clustering
			$cands = [];
			for($gx = $margin; $gx < $region - $margin; $gx += 3){
				for($gz = $margin; $gz < $region - $margin; $gz += 3){
					$cands[] = [$rx * $region + $gx, $rz * $region + $gz];
				}
			}
			$totalCands = count($cands);
			$startIdx = $totalCands > 0 ? (abs($h) % $totalCands) : 0;

			for($i = 0; $i < $totalCands; ++$i){
				[$ccx, $ccz] = $cands[($startIdx + $i * 7) % $totalCands];
				$ph = self::regionHash($ccx, $ccz, $seed, $salt);
				$px0 = ($ccx << 4) + 8;
				$pz0 = ($ccz << 4) + 8;
				[$py0, $pb0] = $this->sampleSurface($level, $px0, $pz0, $gen);

				$chosenLandDir = -1;
				$cxMid = $px0;
				$czMid = $pz0;

				// Step from grid point toward nearby sea waterline (if near coast)
				$dOrder = ($ph >> 4) & 3;
				for($di = 0; $di < 4 && $chosenLandDir < 0; ++$di){
					$dIdx = ($dOrder + $di) & 3;
					[$ldx, $ldz] = $dirs[$dIdx];
					$seaDirIdx = ($dIdx + 2) & 3;
					[$sdx, $sdz] = $dirs[$seaDirIdx];

					$waterX = null;
					$waterZ = null;
					if($py0 >= 63 && $py0 <= 80 && $pb0 !== Biome::OCEAN && $pb0 !== Biome::RIVER){
						for($step = 24; $step <= 112; $step += 24){
							[$wy, ] = $this->sampleSurface($level, $px0 + $sdx * $step, $pz0 + $sdz * $step, $gen);
							if($wy <= 61){
								$waterX = $px0 + $sdx * $step;
								$waterZ = $pz0 + $sdz * $step;
								break;
							}
						}
					}elseif($py0 <= 61){
						for($step = 24; $step <= 112; $step += 24){
							[$ly, $lb] = $this->sampleSurface($level, $px0 + $ldx * $step, $pz0 + $ldz * $step, $gen);
							if($ly >= 63 && $ly <= 78 && $lb !== Biome::OCEAN && $lb !== Biome::RIVER){
								$waterX = $px0;
								$waterZ = $pz0;
								break;
							}
						}
					}
					if($waterX === null){
						continue;
					}

					// Walk inland from water in 8-block steps to pinpoint coastal shoreline
					for($w = 0; $w <= 14; ++$w){
						$tx = $waterX + $ldx * ($w * 8);
						$tz = $waterZ + $ldz * ($w * 8);
						[$ty, $tb] = $this->sampleSurface($level, $tx, $tz, $gen);
						if($ty >= 63 && $ty <= 72 && $tb !== Biome::OCEAN && $tb !== Biome::RIVER && $tb !== Biome::SWAMP){
							$candX = $tx + $ldx * 11;
							$candZ = $tz + $ldz * 11;
							[$cy, $cBiome] = $this->sampleSurface($level, $candX, $candZ, $gen);
							if($cy < 63 || $cy > 72 || $cBiome === Biome::OCEAN || $cBiome === Biome::RIVER || $cBiome === Biome::SWAMP){
								break;
							}
							// Confirm real sea/ocean in seaDir (water<=62 at 22 blocks, deeper water<=60 or OCEAN at 56 blocks)
							[$s1Y, ] = $this->sampleSurface($level, $candX + $sdx * 22, $candZ + $sdz * 22, $gen);
							[$sDeepY, $sDeepB] = $this->sampleSurface($level, $candX + $sdx * 56, $candZ + $sdz * 56, $gen);
							if($s1Y > 62 || ($sDeepB !== Biome::OCEAN && $sDeepY > 60)){
								break;
							}
							// Confirm dry inland shore in landDir (at 18 & 28 blocks)
							[$l1Y, $l1B] = $this->sampleSurface($level, $candX + $ldx * 18, $candZ + $ldz * 18, $gen);
							[$l2Y, $l2B] = $this->sampleSurface($level, $candX + $ldx * 28, $candZ + $ldz * 28, $gen);
							if(
								$l1B === Biome::OCEAN || $l1B === Biome::RIVER || $l1B === Biome::SWAMP ||
								$l2B === Biome::OCEAN || $l2B === Biome::RIVER ||
								$l1Y < 63 || $l1Y > 82 || $l2Y < 63 || $l2Y > 86
							){
								break;
							}

							$anchorCx = $candX >> 4;
							$anchorCz = $candZ >> 4;
							if(self::floorDiv($anchorCx, $region) !== $rx || self::floorDiv($anchorCz, $region) !== $rz){
								break;
							}
							if(VillagePopulator::hasVillageInRegion($anchorCx, $anchorCz, $seed, $this->config, 5)){
								break;
							}
							// Only collide with actually confirmed/resolved higher-priority landmarks (no phantom desert/jungle grids on beaches)
							$tooCloseConfirmed = false;
							foreach(self::LANDMARK_SETS as $otherKey => [$otherPrio, $oDefReg, $oDefCh, $oSalt, ]){
								if($otherKey === "lighthouse" || $otherPrio >= 8){
									continue;
								}
								[$oEn, $oReg, $oCh] = $this->resolveStructureRule($otherKey, $oDefReg, $oDefCh);
								if(!$oEn){
									continue;
								}
								$orx = self::floorDiv($anchorCx, $oReg);
								$orz = self::floorDiv($anchorCz, $oReg);
								for($drx2 = -1; $drx2 <= 1 && !$tooCloseConfirmed; ++$drx2){
									for($drz2 = -1; $drz2 <= 1; ++$drz2){
										$cp = "$seed:$oSalt:$oReg:$oCh:" . ($orx + $drx2) . ":" . ($orz + $drz2);
										$cv = self::$anchorCache[$cp] ?? null;
										if(is_array($cv) && abs($anchorCx - $cv[1]) <= 6 && abs($anchorCz - $cv[2]) <= 6){
											$tooCloseConfirmed = true;
											break;
										}
									}
								}
							}
							if($tooCloseConfirmed){
								break;
							}

							$cxMid = $candX;
							$czMid = $candZ;
							$chosenLandDir = $dIdx;
							break;
						}
					}
				}

				if($chosenLandDir < 0){
					continue;
				}
				[$cy, ] = $this->sampleSurface($level, $cxMid, $czMid, $gen);

				$ox = $cxMid - 9;
				$oz = $czMid - 9;
				$minY = $cy;
				$maxY = $cy;
				$badTerrain = false;
				foreach([[$ox + 2, $oz + 2], [$ox + 16, $oz + 2], [$ox + 2, $oz + 16], [$ox + 16, $oz + 16], [$ox + 9, $oz + 2], [$ox + 9, $oz + 16], [$ox + 2, $oz + 9], [$ox + 16, $oz + 9]] as [$sx, $sz]){
					[$sy, $sb] = $this->sampleSurface($level, $sx, $sz, $gen);
					if($sy < 60 || $sy > 75 || $sb === Biome::RIVER){
						$badTerrain = true;
						break;
					}
					if($sy < $minY) $minY = $sy;
					if($sy > $maxY) $maxY = $sy;
				}
				if($badTerrain || ($maxY - $minY) > 7){
					continue;
				}

				$gy = max(63, min(71, $minY + 1));
				// Template entrance is on North (-Z) face (rotSteps 0=N, 1=E, 2=S, 3=W)
				$winner = [$ph, $ox, $oz, $gy, $chosenLandDir];
				break;
			}

			self::$anchorCache[$cacheKey] = $winner;
		}

		if(!is_array($winner)){
			return;
		}
		[$h, $ox, $oz, $gy, $landDir] = $winner;
		if(!$this->overlapsChunk($ox - 28, $oz - 28, 19 + 56, 19 + 56, $chunkX, $chunkZ)){
			return;
		}

		// Clear beach trees/foliage, level sloping dunes across tower plinth, and ground into shore
		$this->clearVegetatedSpace($out, $ox, $gy, $oz, 19, 36, 19);
		for($lx = 0; $lx < 19; ++$lx){
			for($lz = 0; $lz < 19; ++$lz){
				$dx = $lx - 9;
				$dz = $lz - 9;
				if(($dx * $dx + $dz * $dz) > 90){
					continue;
				}
				$wx = $ox + $lx;
				$wz = $oz + $lz;
				if($out->contains($wx, $wz)){
					for($cyClear = $gy + 1; $cyClear <= min(124, $gy + 8); ++$cyClear){
						$cid = $out->getBlockIdAt($wx, $cyClear, $wz);
						if($cid !== Block::AIR && $cid !== Block::STILL_WATER && $cid !== Block::WATER){
							$out->setBlockIdAt($wx, $cyClear, $wz, Block::AIR);
						}
					}
				}
				$this->groundColumn($out, $wx, $gy, $wz, Block::COBBLESTONE, 0, 10);
			}
		}

		VanillaNbtStructure::place(
			$out,
			"axiom/lighthouse",
			$ox,
			$gy,
			$oz,
			$landDir,
			true,
			$h,
			false,
			static function(int $id, int $meta, int $wx, int $wy, int $wz, int $lx, int $ly, int $lz) : ?array{
				// Upgrade beacon lanterns inside the upper glass lantern room to bright Glowstone
				if($id === Block::TORCH && $ly >= 20){
					return [Block::GLOWSTONE, 0];
				}
				return [$id, $meta];
			}
		);

		// Organic, irregular and sparse footpath leading inland toward beach/meadow (non-symmetrical stepping stones)
		$dirs = [0 => [0, -1], 1 => [1, 0], 2 => [0, 1], 3 => [-1, 0]];
		[$fdx, $fdz] = $dirs[$landDir];
		$perpX = -$fdz;
		$perpZ = $fdx;
		$cxMid = $ox + 9;
		$czMid = $oz + 9;

		for($t = 0; $t <= 24; ++$t){
			$dist = 10 + $t;
			$wave = sin($t * 0.29 + (($h & 15) * 0.41)) * 2.2 + cos($t * 0.63 + (($h >> 4) & 7)) * 1.1;
			$curve = (int) round($wave);
			$pathX = $cxMid + $fdx * $dist + $perpX * $curve;
			$pathZ = $czMid + $fdz * $dist + $perpZ * $curve;

			// Asymmetric width envelope seeded per step so edges never form uniform rows
			$stepHash = abs(($h * 31) ^ ($t * 73856093) ^ ($pathX * 19349663) ^ ($pathZ * 83492791));
			$leftW = -1 - (($stepHash & 3) === 0 && $t < 10 ? 1 : 0);
			$rightW = 1 + ((($stepHash >> 2) & 3) === 0 && $t < 10 ? 1 : 0);

			for($wOff = $leftW; $wOff <= $rightW; ++$wOff){
				$wx = $pathX + $perpX * $wOff;
				$wz = $pathZ + $perpZ * $wOff;
				if(!$out->contains($wx, $wz)){
					continue;
				}
				[$sy, $sb] = $this->sampleSurface($level, $wx, $wz, $gen);
				if($sy < 63 || $sy > 84 || $sb === Biome::OCEAN || $sb === Biome::RIVER){
					continue;
				}
				$mix = abs($wx * 73856093 ^ $wz * 19349663 ^ ($h + $t * 2654435));
				$edgeDist = abs($wOff);
				// Sparse scatter: center stones ~65% early tapering to ~30% far out; outer margins leave natural grass/sand
				$keepPct = $t < 4 ? ($edgeDist <= 1 ? 80 : 45) : ($edgeDist === 0 ? max(38, 72 - ($t * 2)) : max(18, 42 - ($t * 2)));
				if(($mix % 100) >= $keepPct){
					continue;
				}
				for($ay = 1; $ay <= 3; ++$ay){
					$aboveId = $out->getBlockIdAt($wx, $sy + $ay, $wz);
					if(
						$aboveId === Block::TALL_GRASS || $aboveId === Block::DANDELION || $aboveId === Block::RED_FLOWER ||
						$aboveId === Block::DOUBLE_PLANT || $aboveId === Block::SNOW_LAYER || $aboveId === Block::DEAD_BUSH ||
						$aboveId === Block::CACTUS
					){
						$out->setBlockIdAt($wx, $sy + $ay, $wz, Block::AIR);
					}
				}
				$tileRoll = ($mix >> 7) % 10;
				if($t <= 2 && $tileRoll < 2){
					$tileId = Block::COBBLESTONE;
				}elseif($tileRoll < 5){
					$tileId = Block::GRAVEL;
				}elseif($tileRoll < 8){
					$tileId = Block::SAND;
				}else{
					$tileId = Block::GRASS;
				}
				$this->groundColumn($out, $wx, $sy, $wz, Block::DIRT, 0, 1);
				$this->setBlock($out, $wx, $sy, $wz, $tileId, 0);
			}
		}
	}
}
