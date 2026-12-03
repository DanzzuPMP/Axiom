<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\level\generator\populator;

use pocketmine\block\Block;
use pocketmine\block\BlockFactory;
use pocketmine\level\biome\Biome;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\normal\Normal;
use pocketmine\utils\Random;
use function abs;
use function cos;
use function floor;
use function max;
use function min;
use function round;
use function sin;
use function sqrt;

/**
 * Generates deterministic, chunk-clipped 0.15.10-compatible overworld structures:
 * Desert Temples, Desert Wells/Oases, Swamp Witch Huts, Snowy Igloos,
 * Overgrown Stone Ruins/Camps, and Underground Monster Dungeons.
 */
class StructurePopulator extends Populator{

	private ?Normal $generator;

	public function __construct(?Normal $generator = null){
		$this->generator = $generator;
	}

	private static function floorDiv(int $a, int $b) : int{
		return (int) floor($a / $b);
	}

	private static function regionHash(int $rx, int $rz, int $seed, int $salt) : int{
		$h = (($rx * 374761393) + ($rz * 668265263) + ($seed & 0xffffffff) + ($salt * 2654435761)) & 0x7fffffff;
		$h = (($h ^ ($h >> 13)) * 1274126177) & 0x7fffffff;
		return ($h ^ ($h >> 16)) & 0x7fffffff;
	}

	private function resolveGenerator(int $seed) : ?Normal{
		return $this->generator ?? Normal::forSeed($seed);
	}

	private function sampleSurface(ChunkManager $level, int $wx, int $wz, ?Normal $gen) : array{
		if($gen !== null){
			return $gen->sampleSurfaceInfo($wx, $wz);
		}
		$chunk = $level->getChunk($wx >> 4, $wz >> 4);
		if($chunk === null){
			return [-1, -1];
		}
		$bid = $chunk->getBiomeId($wx & 0x0f, $wz & 0x0f);
		$start = min(124, $chunk->getHighestBlockAt($wx & 0x0f, $wz & 0x0f) + 1);
		for($y = $start; $y >= 40; --$y){
			$id = $level->getBlockIdAt($wx, $y, $wz);
			if($id !== Block::AIR and $id !== Block::SNOW_LAYER and $id !== Block::LEAVES and $id !== Block::LEAVES2 and $id !== Block::LOG){
				return [$y, $bid];
			}
		}
		return [-1, $bid];
	}

	/**
	 * Measure surface range across footprint using deterministic terrain sampling.
	 *
	 * @return array{0:int,1:int,2:int}|null [minY, maxY, span]
	 */
	private function measureFootprint(ChunkManager $level, int $ox, int $oz, int $w, int $d, ?Normal $gen, bool $allowWater = false) : ?array{
		$minY = 255;
		$maxY = 0;
		$stepX = max(1, (int) ($w / 3));
		$stepZ = max(1, (int) ($d / 3));

		for($lx = 0; $lx < $w; $lx += $stepX){
			for($lz = 0; $lz < $d; $lz += $stepZ){
				[$y, $bid] = $this->sampleSurface($level, $ox + $lx, $oz + $lz, $gen);
				if($y < 40 or $y > 96){
					return null;
				}
				if(!$allowWater and ($y < 63 or $bid === Biome::OCEAN or $bid === Biome::RIVER)){
					return null;
				}
				if($y < $minY) $minY = $y;
				if($y > $maxY) $maxY = $y;
			}
		}
		foreach([[$ox, $oz], [$ox + $w - 1, $oz], [$ox, $oz + $d - 1], [$ox + $w - 1, $oz + $d - 1]] as [$cx, $cz]){
			[$y, $bid] = $this->sampleSurface($level, $cx, $cz, $gen);
			if($y < 40 or $y > 96){
				return null;
			}
			if(!$allowWater and ($y < 63 or $bid === Biome::OCEAN or $bid === Biome::RIVER)){
				return null;
			}
			if($y < $minY) $minY = $y;
			if($y > $maxY) $maxY = $y;
		}
		return [$minY, $maxY, $maxY - $minY];
	}

	public function populate(ChunkManager $level, int $chunkX, int $chunkZ, Random $random) : void{
		$seed = $level->getSeed();
		$gen = $this->resolveGenerator($seed);
		$clipped = new ClippedChunkManager($level, $chunkX, $chunkZ);

		$this->tryDesertTemple($clipped, $level, $chunkX, $chunkZ, $seed, $gen);
		$this->tryDesertFeature($clipped, $level, $chunkX, $chunkZ, $seed, $gen);
		$this->tryWitchHut($clipped, $level, $chunkX, $chunkZ, $seed, $gen);
		$this->trySnowyIgloo($clipped, $level, $chunkX, $chunkZ, $seed, $gen);
		$this->tryTaigaCabin($clipped, $level, $chunkX, $chunkZ, $seed, $gen);
		$this->tryForestShrine($clipped, $level, $chunkX, $chunkZ, $seed, $gen);
		$this->tryMountainOutpost($clipped, $level, $chunkX, $chunkZ, $seed, $gen);
		$this->tryStoneRuinOrCamp($clipped, $level, $chunkX, $chunkZ, $seed, $gen);
		$this->tryDungeon($clipped, $level, $chunkX, $chunkZ, $seed, $gen);
	}

	private function overlapsChunk(int $ox, int $oz, int $w, int $d, int $chunkX, int $chunkZ) : bool{
		$cMinX = $chunkX << 4;
		$cMaxX = $cMinX + 15;
		$cMinZ = $chunkZ << 4;
		$cMaxZ = $cMinZ + 15;
		return ($ox + $w - 1 >= $cMinX) and ($ox <= $cMaxX) and ($oz + $d - 1 >= $cMinZ) and ($oz <= $cMaxZ);
	}

	private function clearVegetatedSpace(ClippedChunkManager $out, int $ox, int $oy, int $oz, int $w, int $h, int $d) : void{
		for($x = $ox; $x < $ox + $w; ++$x){
			for($z = $oz; $z < $oz + $d; ++$z){
				if(!$out->contains($x, $z)){
					continue;
				}
				for($y = $oy; $y < $oy + $h and $y < 126; ++$y){
					$id = $out->getBlockIdAt($x, $y, $z);
					if(
						$id === Block::LOG or $id === Block::LEAVES or $id === Block::LEAVES2 or
						$id === Block::TALL_GRASS or $id === Block::DANDELION or $id === Block::RED_FLOWER or
						$id === Block::DOUBLE_PLANT or $id === Block::SNOW_LAYER or $id === Block::CACTUS or
						$id === Block::DEAD_BUSH or $id === Block::VINE or $id === Block::BROWN_MUSHROOM or
						$id === Block::RED_MUSHROOM
					){
						$out->setBlockIdAt($x, $y, $z, Block::AIR);
						$out->setBlockDataAt($x, $y, $z, 0);
					}
				}
			}
		}
	}

	private function groundColumn(ClippedChunkManager $out, int $x, int $y, int $z, int $blockId, int $meta = 0, int $maxDepth = 5) : void{
		if(!$out->contains($x, $z)){
			return;
		}
		for($dy = 1; $dy <= $maxDepth; ++$dy){
			$by = $y - $dy;
			if($by <= 5){
				break;
			}
			$cur = $out->getBlockIdAt($x, $by, $z);
			if($cur === Block::AIR or $cur === Block::WATER or $cur === Block::STILL_WATER or $cur === Block::SNOW_LAYER or $cur === Block::TALL_GRASS){
				$out->setBlockIdAt($x, $by, $z, $blockId);
				$out->setBlockDataAt($x, $by, $z, $meta);
			}else{
				break;
			}
		}
	}

	private function setBlock(ClippedChunkManager $out, int $x, int $y, int $z, int $id, int $data = 0) : void{
		if($y <= 2 or $y >= 126 or !$out->contains($x, $z)){
			return;
		}
		$out->setBlockIdAt($x, $y, $z, $id);
		$out->setBlockDataAt($x, $y, $z, $data);
	}

	/**
	 * 1. Classic 0.15.10 Desert Temple (21x21) with underground TNT-trapped treasure room & 4 chests.
	 */
	private function tryDesertTemple(ClippedChunkManager $out, ChunkManager $level, int $chunkX, int $chunkZ, int $seed, ?Normal $gen) : void{
		$region = 30;
		$rx = self::floorDiv($chunkX, $region);
		$rz = self::floorDiv($chunkZ, $region);
		$h = self::regionHash($rx, $rz, $seed, 0x11A2B3);

		$ccx = $rx * $region + 5 + (abs($h) % ($region - 10));
		$ccz = $rz * $region + 5 + (abs($h >> 8) % ($region - 10));
		if(abs($chunkX - $ccx) > 2 or abs($chunkZ - $ccz) > 2){
			return;
		}
		if(VillagePopulator::hasVillageInRegion($ccx, $ccz, $seed)){
			return;
		}

		$ox = ($ccx << 4) - 2;
		$oz = ($ccz << 4) - 2;
		$w = 21;
		$d = 21;
		if(!$this->overlapsChunk($ox, $oz, $w, $d, $chunkX, $chunkZ)){
			return;
		}

		[, $biome] = $this->sampleSurface($level, $ox + 10, $oz + 10, $gen);
		if($biome !== Biome::DESERT){
			return;
		}
		$stats = $this->measureFootprint($level, $ox, $oz, $w, $d, $gen);
		if($stats === null or $stats[2] > 5){
			return;
		}
		$gy = (int) round(($stats[0] + $stats[1]) * 0.5);
		if($gy < 64 or $gy > 86){
			return;
		}

		$this->clearVegetatedSpace($out, $ox, $gy, $oz, $w, 16, $d);

		// Foundation & floor
		for($lx = 0; $lx < $w; ++$lx){
			for($lz = 0; $lz < $d; ++$lz){
				$wx = $ox + $lx;
				$wz = $oz + $lz;
				if(!$out->contains($wx, $wz)){
					continue;
				}
				$this->groundColumn($out, $wx, $gy, $wz, Block::SANDSTONE, 0, 12);
				$this->setBlock($out, $wx, $gy, $wz, Block::SANDSTONE, 0);
			}
		}

		// Stepped pyramid body (levels y = gy+1 .. gy+9)
		for($ly = 1; $ly <= 9; ++$ly){
			$inset = $ly - 1;
			if($inset > 9){
				break;
			}
			for($lx = $inset; $lx < $w - $inset; ++$lx){
				for($lz = $inset; $lz < $d - $inset; ++$lz){
					$isWall = ($lx === $inset or $lx === $w - 1 - $inset or $lz === $inset or $lz === $d - 1 - $inset);
					if($ly === 9 and $lx === 10 and $lz === 10){
						// Top skylight opening
						$this->setBlock($out, $ox + $lx, $gy + $ly, $oz + $lz, Block::AIR, 0);
					}elseif($isWall or $ly === 9){
						$this->setBlock($out, $ox + $lx, $gy + $ly, $oz + $lz, Block::SANDSTONE, 0);
					}else{
						$this->setBlock($out, $ox + $lx, $gy + $ly, $oz + $lz, Block::AIR, 0);
					}
				}
			}
		}

		// Entrance archway on South (+Z) or North (-Z) face (South face: lz = 0..2, lx = 8..12)
		for($lx = 9; $lx <= 11; ++$lx){
			for($ly = 1; $ly <= 3; ++$ly){
				for($lz = 0; $lz <= 2; ++$lz){
					$this->setBlock($out, $ox + $lx, $gy + $ly, $oz + $lz, Block::AIR, 0);
				}
			}
		}
		$this->setBlock($out, $ox + 10, $gy + 4, $oz + 0, Block::SANDSTONE, 1);

		// Twin front corner towers
		foreach([0, 16] as $tx){
			for($lx = $tx; $lx < $tx + 5; ++$lx){
				for($lz = 0; $lz < 5; ++$lz){
					for($ly = 1; $ly <= 9; ++$ly){
						$isOuter = ($lx === $tx or $lx === $tx + 4 or $lz === 0 or $lz === 4);
						if($ly === 9){
							$edge = $isOuter;
							$this->setBlock($out, $ox + $lx, $gy + $ly, $oz + $lz, $edge ? Block::SANDSTONE_STAIRS : Block::SANDSTONE, 0);
						}elseif($isOuter){
							$meta = 0;
							if($ly === 5 and ($lx === $tx + 2 or $lz === 2)){
								$meta = 1; // Chiseled accent
							}
							$this->setBlock($out, $ox + $lx, $gy + $ly, $oz + $lz, Block::SANDSTONE, $meta);
						}else{
							$this->setBlock($out, $ox + $lx, $gy + $ly, $oz + $lz, Block::AIR, 0);
						}
					}
				}
			}
			// Terracotta ankh motifs on tower front (lz = 0)
			$this->setBlock($out, $ox + $tx + 2, $gy + 4, $oz, Block::STAINED_CLAY, 1);
			$this->setBlock($out, $ox + $tx + 2, $gy + 5, $oz, Block::STAINED_CLAY, 1);
			$this->setBlock($out, $ox + $tx + 2, $gy + 6, $oz, Block::STAINED_CLAY, 1);
			$this->setBlock($out, $ox + $tx + 1, $gy + 5, $oz, Block::STAINED_CLAY, 1);
			$this->setBlock($out, $ox + $tx + 3, $gy + 5, $oz, Block::STAINED_CLAY, 1);
			$this->setBlock($out, $ox + $tx + 2, $gy + 7, $oz, Block::SANDSTONE, 1);
		}

		// Center floor mosaic (orange + blue stained clay)
		for($dx = -2; $dx <= 2; ++$dx){
			for($dz = -2; $dz <= 2; ++$dz){
				if(abs($dx) === 2 or abs($dz) === 2){
					$this->setBlock($out, $ox + 10 + $dx, $gy, $oz + 10 + $dz, Block::STAINED_CLAY, 1); // Orange
				}
			}
		}
		$this->setBlock($out, $ox + 10, $gy, $oz + 10, Block::STAINED_CLAY, 11); // Center blue terracotta

		// Secret underground treasure chamber (gy - 11 .. gy - 1)
		for($lx = 8; $lx <= 12; ++$lx){
			for($lz = 8; $lz <= 12; ++$lz){
				$isWall = ($lx === 8 or $lx === 12 or $lz === 8 or $lz === 12);
				for($ly = -10; $ly <= -1; ++$ly){
					if($isWall){
						$this->setBlock($out, $ox + $lx, $gy + $ly, $oz + $lz, Block::SANDSTONE, $ly === -8 ? 1 : 0);
					}else{
						$this->setBlock($out, $ox + $lx, $gy + $ly, $oz + $lz, Block::AIR, 0);
					}
				}
				// Chamber floor & TNT pit
				if(!$isWall){
					$this->setBlock($out, $ox + $lx, $gy - 11, $oz + $lz, Block::SANDSTONE, 0);
					$this->setBlock($out, $ox + $lx, $gy - 12, $oz + $lz, Block::TNT, 0);
					$this->setBlock($out, $ox + $lx, $gy - 13, $oz + $lz, Block::SANDSTONE, 0);
				}
			}
		}
		$this->setBlock($out, $ox + 10, $gy - 10, $oz + 10, Block::STONE_PRESSURE_PLATE, 0);
		// 4 Loot Chests facing chamber center
		$this->setBlock($out, $ox + 10, $gy - 10, $oz + 9, Block::CHEST, 3);
		$this->setBlock($out, $ox + 10, $gy - 10, $oz + 11, Block::CHEST, 2);
		$this->setBlock($out, $ox + 9, $gy - 10, $oz + 10, Block::CHEST, 5);
		$this->setBlock($out, $ox + 11, $gy - 10, $oz + 10, Block::CHEST, 4);
	}

	/**
	 * 2. Desert Wells & Natural Palm Oases (16x16 chunk grid).
	 */
	private function tryDesertFeature(ClippedChunkManager $out, ChunkManager $level, int $chunkX, int $chunkZ, int $seed, ?Normal $gen) : void{
		$region = 16;
		$rx = self::floorDiv($chunkX, $region);
		$rz = self::floorDiv($chunkZ, $region);
		$h = self::regionHash($rx, $rz, $seed, 0x22B4C5);

		$ccx = $rx * $region + 3 + (abs($h) % ($region - 6));
		$ccz = $rz * $region + 3 + (abs($h >> 7) % ($region - 6));
		if(abs($chunkX - $ccx) > 1 or abs($chunkZ - $ccz) > 1){
			return;
		}
		if(VillagePopulator::hasVillageInRegion($ccx, $ccz, $seed)){
			return;
		}

		$cx = ($ccx << 4) + 8;
		$cz = ($ccz << 4) + 8;
		[$gy, $biome] = $this->sampleSurface($level, $cx, $cz, $gen);
		if($biome !== Biome::DESERT or $gy < 63 or $gy > 86){
			return;
		}

		$isOasis = ($h & 1) === 1;
		if(!$isOasis){
			// Classic 5x5 Sandstone Desert Well
			$ox = $cx - 2;
			$oz = $cz - 2;
			if(!$this->overlapsChunk($ox, $oz, 5, 5, $chunkX, $chunkZ)){
				return;
			}
			$stats = $this->measureFootprint($level, $ox, $oz, 5, 5, $gen);
			if($stats === null or $stats[2] > 2){
				return;
			}
			$y = $stats[0];
			$this->clearVegetatedSpace($out, $ox, $y + 1, $oz, 5, 6, 5);

			for($lx = 0; $lx < 5; ++$lx){
				for($lz = 0; $lz < 5; ++$lz){
					$wx = $ox + $lx;
					$wz = $oz + $lz;
					$this->groundColumn($out, $wx, $y, $wz, Block::SANDSTONE, 0, 3);
					$isInner = ($lx >= 1 and $lx <= 3 and $lz >= 1 and $lz <= 3);
					$isCenter = ($lx === 2 and $lz === 2);
					$this->setBlock($out, $wx, $y - 1, $wz, Block::SANDSTONE, 0);
					if($isCenter){
						$this->setBlock($out, $wx, $y, $wz, Block::STILL_WATER, 0);
						$this->setBlock($out, $wx, $y + 1, $wz, Block::AIR, 0);
					}elseif($isInner and ($lx === 2 or $lz === 2)){
						$this->setBlock($out, $wx, $y, $wz, Block::STILL_WATER, 0);
						$this->setBlock($out, $wx, $y + 1, $wz, Block::STONE_SLAB, 1); // Sandstone slab step
					}else{
						$this->setBlock($out, $wx, $y, $wz, Block::SANDSTONE, 0);
						$this->setBlock($out, $wx, $y + 1, $wz, $isInner ? Block::SANDSTONE : Block::STONE_SLAB, $isInner ? 0 : 1);
					}
					// 4 corner pillars
					if(($lx === 1 or $lx === 3) and ($lz === 1 or $lz === 3)){
						$this->setBlock($out, $wx, $y + 2, $wz, Block::SANDSTONE, 0);
						$this->setBlock($out, $wx, $y + 3, $wz, Block::SANDSTONE, 0);
					}
					if($isInner){
						$this->setBlock($out, $wx, $y + 4, $wz, $isCenter ? Block::SANDSTONE : Block::STONE_SLAB, $isCenter ? 0 : 1);
					}
				}
			}
			$this->setBlock($out, $cx, $y + 4, $cz, Block::SANDSTONE, 0);
			return;
		}

		// Natural Desert Oasis (organic water basin + grass rim + palm trees)
		$ox = $cx - 6;
		$oz = $cz - 6;
		if(!$this->overlapsChunk($ox, $oz, 13, 13, $chunkX, $chunkZ)){
			return;
		}
		$stats = $this->measureFootprint($level, $ox, $oz, 13, 13, $gen);
		if($stats === null or $stats[2] > 2){
			return;
		}
		$y = $stats[0];
		$this->clearVegetatedSpace($out, $ox, $y + 1, $oz, 13, 10, 13);

		for($dx = -5; $dx <= 5; ++$dx){
			for($dz = -5; $dz <= 5; ++$dz){
				$wx = $cx + $dx;
				$wz = $cz + $dz;
				if(!$out->contains($wx, $wz)){
					continue;
				}
				$wobble = sin($dx * 0.7 + ($h & 7)) * 0.6 + cos($dz * 0.8) * 0.6;
				$dist = sqrt($dx * $dx + $dz * $dz) + $wobble * 0.5;
				if($dist <= 2.9){
					$this->setBlock($out, $wx, $y - 1, $wz, Block::CLAY_BLOCK, 0);
					$this->setBlock($out, $wx, $y, $wz, Block::STILL_WATER, 0);
					$this->setBlock($out, $wx, $y + 1, $wz, Block::AIR, 0);
				}elseif($dist <= 4.3){
					$this->groundColumn($out, $wx, $y, $wz, Block::SAND, 0, 3);
					$this->setBlock($out, $wx, $y, $wz, Block::GRASS, 0);
					if((abs($wx * 13 + $wz * 29) % 5) === 0){
						$this->setBlock($out, $wx, $y + 1, $wz, Block::SUGARCANE_BLOCK, 0);
						$this->setBlock($out, $wx, $y + 2, $wz, Block::SUGARCANE_BLOCK, 0);
					}
				}
			}
		}

		// Two leaning jungle-wood oasis palms
		foreach([[3, -2, -1, 0], [-3, 3, 1, -1]] as $idx => [$pxOff, $pzOff, $leanX, $leanZ]){
			$px = $cx + $pxOff;
			$pz = $cz + $pzOff;
			$hPalm = 5 + (($h >> ($idx * 3)) & 1);
			for($py = 1; $py <= $hPalm; ++$py){
				$tx = $px + ($py >= 3 ? $leanX : 0);
				$tz = $pz + ($py >= 3 ? $leanZ : 0);
				$this->setBlock($out, $tx, $y + $py, $tz, Block::LOG, 3); // Jungle log
			}
			$topX = $px + $leanX;
			$topZ = $pz + $leanZ;
			$topY = $y + $hPalm;
			$this->setBlock($out, $topX, $topY + 1, $topZ, Block::LEAVES, 3);
			foreach([[1, 0], [-1, 0], [0, 1], [0, -1]] as [$fx, $fz]){
				$this->setBlock($out, $topX + $fx, $topY, $topZ + $fz, Block::LEAVES, 3);
				$this->setBlock($out, $topX + $fx * 2, $topY - 1, $topZ + $fz * 2, Block::LEAVES, 3);
			}
		}
	}

	/**
	 * 3. Classic Swamp Witch Hut on oak stilts (18x18 chunk grid).
	 */
	private function tryWitchHut(ClippedChunkManager $out, ChunkManager $level, int $chunkX, int $chunkZ, int $seed, ?Normal $gen) : void{
		$region = 18;
		$rx = self::floorDiv($chunkX, $region);
		$rz = self::floorDiv($chunkZ, $region);
		$h = self::regionHash($rx, $rz, $seed, 0x33C6D7);

		$ccx = $rx * $region + 3 + (abs($h) % ($region - 6));
		$ccz = $rz * $region + 3 + (abs($h >> 8) % ($region - 6));
		if(abs($chunkX - $ccx) > 1 or abs($chunkZ - $ccz) > 1){
			return;
		}

		$ox = ($ccx << 4) + 4;
		$oz = ($ccz << 4) + 4;
		$w = 7;
		$d = 9;
		if(!$this->overlapsChunk($ox, $oz, $w, $d, $chunkX, $chunkZ)){
			return;
		}
		[, $biome] = $this->sampleSurface($level, $ox + 3, $oz + 4, $gen);
		if($biome !== Biome::SWAMP){
			return;
		}
		$stats = $this->measureFootprint($level, $ox, $oz, $w, $d, $gen, true);
		if($stats === null or $stats[1] > 72){
			return;
		}
		$floorY = 65;
		$this->clearVegetatedSpace($out, $ox - 1, $floorY, $oz - 1, $w + 2, 7, $d + 2);

		// 4 corner stilts extending to swamp bed
		foreach([[0, 2], [6, 2], [0, 8], [6, 8]] as [$sx, $sz]){
			for($sy = $floorY - 1; $sy >= 57; --$sy){
				$cur = $out->getBlockIdAt($ox + $sx, $sy, $oz + $sz);
				$this->setBlock($out, $ox + $sx, $sy, $oz + $sz, Block::LOG, 0);
				if($cur !== Block::AIR and $cur !== Block::WATER and $cur !== Block::STILL_WATER){
					break;
				}
			}
		}

		// Spruce floor platform (7x9, porch at z=0..1, cabin at z=2..8)
		for($lx = 0; $lx < $w; ++$lx){
			for($lz = 0; $lz < $d; ++$lz){
				$this->setBlock($out, $ox + $lx, $floorY, $oz + $lz, Block::PLANKS, 1); // Spruce
			}
		}
		// Porch fence & entrance
		$this->setBlock($out, $ox + 1, $floorY + 1, $oz + 0, Block::FENCE, 0);
		$this->setBlock($out, $ox + 2, $floorY + 1, $oz + 0, Block::FENCE, 0);
		$this->setBlock($out, $ox + 4, $floorY + 1, $oz + 0, Block::FENCE, 0);
		$this->setBlock($out, $ox + 5, $floorY + 1, $oz + 0, Block::FENCE, 0);

		// Cabin walls (z = 2..8, y = floorY+1..floorY+3)
		for($ly = 1; $ly <= 3; ++$ly){
			for($lx = 0; $lx < $w; ++$lx){
				for($lz = 2; $lz < $d; ++$lz){
					$isWall = ($lx === 0 or $lx === $w - 1 or $lz === 2 or $lz === $d - 1);
					if(!$isWall){
						$this->setBlock($out, $ox + $lx, $floorY + $ly, $oz + $lz, Block::AIR, 0);
						continue;
					}
					if($lx === 3 and $lz === 2 and $ly <= 2){
						$this->setBlock($out, $ox + $lx, $floorY + $ly, $oz + $lz, Block::AIR, 0);
					}elseif($ly === 2 and (($lx === 0 and $lz === 5) or ($lx === 6 and $lz === 5) or ($lz === 8 and $lx === 3))){
						$this->setBlock($out, $ox + $lx, $floorY + $ly, $oz + $lz, Block::FENCE, 0);
					}elseif(($lx === 0 or $lx === 6) and ($lz === 2 or $lz === 8)){
						$this->setBlock($out, $ox + $lx, $floorY + $ly, $oz + $lz, Block::LOG, 0);
					}else{
						$this->setBlock($out, $ox + $lx, $floorY + $ly, $oz + $lz, Block::PLANKS, 1);
					}
				}
			}
		}
		// Roof
		for($lx = -1; $lx <= $w; ++$lx){
			for($lz = 1; $lz <= $d; ++$lz){
				$isEdge = ($lx === -1 or $lx === $w or $lz === 1 or $lz === $d);
				$this->setBlock($out, $ox + $lx, $floorY + 4, $oz + $lz, $isEdge ? Block::SPRUCE_STAIRS : Block::PLANKS, $isEdge ? ($lx === -1 ? 0 : ($lx === $w ? 1 : ($lz === 1 ? 2 : 3))) : 1);
			}
		}

		// Interior furniture (0.15.10 valid)
		$this->setBlock($out, $ox + 2, $floorY + 1, $oz + 6, Block::CRAFTING_TABLE, 0);
		$this->setBlock($out, $ox + 4, $floorY + 1, $oz + 6, Block::CAULDRON_BLOCK, 0);
		$this->setBlock($out, $ox + 5, $floorY + 2, $oz + 5, Block::FLOWER_POT_BLOCK, 0);
		$this->setBlock($out, $ox + 3, $floorY + 3, $oz + 3, Block::TORCH, 5);
	}

	/**
	 * 4. Snowy Igloo Cabin (9x9) in Ice Plains using strictly 0.15.10 blocks (18x18 chunk grid).
	 */
	private function trySnowyIgloo(ClippedChunkManager $out, ChunkManager $level, int $chunkX, int $chunkZ, int $seed, ?Normal $gen) : void{
		$region = 18;
		$rx = self::floorDiv($chunkX, $region);
		$rz = self::floorDiv($chunkZ, $region);
		$h = self::regionHash($rx, $rz, $seed, 0x44D8E9);

		$ccx = $rx * $region + 3 + (abs($h) % ($region - 6));
		$ccz = $rz * $region + 3 + (abs($h >> 8) % ($region - 6));
		if(abs($chunkX - $ccx) > 1 or abs($chunkZ - $ccz) > 1){
			return;
		}
		if(VillagePopulator::hasVillageInRegion($ccx, $ccz, $seed)){
			return;
		}

		$cx = ($ccx << 4) + 8;
		$cz = ($ccz << 4) + 8;
		$ox = $cx - 4;
		$oz = $cz - 4;
		if(!$this->overlapsChunk($ox, $oz, 9, 11, $chunkX, $chunkZ)){
			return;
		}
		[, $biome] = $this->sampleSurface($level, $cx, $cz, $gen);
		if($biome !== Biome::ICE_PLAINS){
			return;
		}
		$stats = $this->measureFootprint($level, $ox, $oz, 9, 9, $gen);
		if($stats === null or $stats[2] > 2){
			return;
		}
		$gy = $stats[0];
		$this->clearVegetatedSpace($out, $ox - 1, $gy + 1, $oz - 1, 11, 8, 12);

		// Snow dome igloo (radius 4.2) + south tunnel entrance
		for($dx = -4; $dx <= 4; ++$dx){
			for($dz = -4; $dz <= 4; ++$dz){
				$wx = $cx + $dx;
				$wz = $cz + $dz;
				$r2 = $dx * $dx + $dz * $dz;
				if($r2 > 18){
					continue;
				}
				$this->groundColumn($out, $wx, $gy, $wz, Block::SNOW_BLOCK, 0, 3);
				$this->setBlock($out, $wx, $gy, $wz, $r2 <= 8 ? Block::PLANKS : Block::SNOW_BLOCK, $r2 <= 8 ? 1 : 0);

				$maxH = $r2 <= 5 ? 4 : ($r2 <= 11 ? 3 : 2);
				for($ly = 1; $ly <= $maxH; ++$ly){
					$isShell = ($ly === $maxH or $r2 >= 12);
					if($isShell){
						$isWindow = ($ly === 2 and (($dx === -4 or $dx === 4) and $dz === 0));
						$this->setBlock($out, $wx, $gy + $ly, $wz, $isWindow ? Block::ICE : Block::SNOW_BLOCK, 0);
					}else{
						$this->setBlock($out, $wx, $gy + $ly, $wz, Block::AIR, 0);
					}
				}
			}
		}

		// South arched entrance tunnel (dz = 4..6, dx = -1..1)
		for($dz = 4; $dz <= 6; ++$dz){
			$this->groundColumn($out, $cx - 1, $gy, $cz + $dz, Block::SNOW_BLOCK, 0, 3);
			$this->groundColumn($out, $cx, $gy, $cz + $dz, Block::SNOW_BLOCK, 0, 3);
			$this->groundColumn($out, $cx + 1, $gy, $cz + $dz, Block::SNOW_BLOCK, 0, 3);
			$this->setBlock($out, $cx - 1, $gy + 1, $cz + $dz, Block::SNOW_BLOCK, 0);
			$this->setBlock($out, $cx + 1, $gy + 1, $cz + $dz, Block::SNOW_BLOCK, 0);
			$this->setBlock($out, $cx - 1, $gy + 2, $cz + $dz, Block::SNOW_BLOCK, 0);
			$this->setBlock($out, $cx, $gy + 2, $cz + $dz, Block::SNOW_BLOCK, 0);
			$this->setBlock($out, $cx + 1, $gy + 2, $cz + $dz, Block::SNOW_BLOCK, 0);
			$this->setBlock($out, $cx, $gy + 1, $cz + $dz, Block::AIR, 0);
			$this->setBlock($out, $cx, $gy, $cz + $dz, Block::PACKED_ICE, 0);
		}

		// Cozy interior
		$this->setBlock($out, $cx, $gy + 1, $cz, Block::CARPET, 14); // Red carpet
		$this->setBlock($out, $cx - 1, $gy + 1, $cz, Block::CARPET, 0);
		$this->setBlock($out, $cx + 1, $gy + 1, $cz, Block::CARPET, 0);
		$this->setBlock($out, $cx - 2, $gy + 1, $cz - 2, Block::FURNACE, 3);
		$this->setBlock($out, $cx + 2, $gy + 1, $cz - 2, Block::CRAFTING_TABLE, 0);
		$this->setBlock($out, $cx, $gy + 1, $cz - 2, Block::CHEST, 3);
		$this->setBlock($out, $cx, $gy + 2, $cz - 2, Block::TORCH, 5);
	}

	/**
	 * 5. Overgrown Ancient Stone Ruins & Traveler Camps (14x14 chunk grid) in temperate biomes.
	 */
	private function tryStoneRuinOrCamp(ClippedChunkManager $out, ChunkManager $level, int $chunkX, int $chunkZ, int $seed, ?Normal $gen) : void{
		$region = 14;
		$rx = self::floorDiv($chunkX, $region);
		$rz = self::floorDiv($chunkZ, $region);
		$h = self::regionHash($rx, $rz, $seed, 0x55E9FA);

		$ccx = $rx * $region + 2 + (abs($h) % ($region - 4));
		$ccz = $rz * $region + 2 + (abs($h >> 8) % ($region - 4));
		if(abs($chunkX - $ccx) > 1 or abs($chunkZ - $ccz) > 1){
			return;
		}
		if(VillagePopulator::hasVillageInRegion($ccx, $ccz, $seed)){
			return;
		}

		$cx = ($ccx << 4) + 8;
		$cz = ($ccz << 4) + 8;
		[$midY, $biome] = $this->sampleSurface($level, $cx, $cz, $gen);
		if(
			$biome !== Biome::PLAINS and
			$biome !== Biome::FOREST and
			$biome !== Biome::BIRCH_FOREST and
			$biome !== Biome::TAIGA and
			$biome !== Biome::SMALL_MOUNTAINS
		){
			return;
		}

		$ox = $cx - 4;
		$oz = $cz - 4;
		if(!$this->overlapsChunk($ox, $oz, 9, 9, $chunkX, $chunkZ)){
			return;
		}
		$stats = $this->measureFootprint($level, $ox, $oz, 9, 9, $gen);
		if($stats === null or $stats[2] > 2){
			return;
		}
		$gy = $stats[0];
		$this->clearVegetatedSpace($out, $ox, $gy + 1, $oz, 9, 9, 9);

		$isTower = ($h & 1) === 0;
		if($isTower){
			// Weathered crumbling stone-brick watchtower ruin (7x7)
			for($dx = -3; $dx <= 3; ++$dx){
				for($dz = -3; $dz <= 3; ++$dz){
					$wx = $cx + $dx;
					$wz = $cz + $dz;
					$isWall = (abs($dx) === 3 or abs($dz) === 3);
					$isCorner = (abs($dx) === 3 and abs($dz) === 3);
					$colHash = abs($wx * 31 + $wz * 17 + $h);

					$this->groundColumn($out, $wx, $gy, $wz, Block::MOSSY_COBBLESTONE, 0, 3);
					if(!$isWall){
						if(($colHash % 3) === 0){
							$this->setBlock($out, $wx, $gy, $wz, Block::MOSSY_COBBLESTONE, 0);
						}elseif(($colHash % 5) === 0){
							$this->setBlock($out, $wx, $gy, $wz, Block::COBBLESTONE, 0);
						}
						continue;
					}
					// Ruined doorway on south wall
					if($dz === 3 and abs($dx) <= 1){
						$this->setBlock($out, $wx, $gy, $wz, Block::MOSSY_COBBLESTONE, 0);
						continue;
					}
					$wallH = $isCorner ? (4 + ($colHash % 3)) : (2 + ($colHash % 3));
					for($ly = 1; $ly <= $wallH; ++$ly){
						$brickMeta = ($colHash + $ly) % 5 === 0 ? 2 : (($colHash + $ly) % 3 === 0 ? 1 : 0);
						$blockId = ($colHash % 7 === 0) ? Block::MOSSY_COBBLESTONE : Block::STONE_BRICK;
						$this->setBlock($out, $wx, $gy + $ly, $wz, $blockId, $blockId === Block::STONE_BRICK ? $brickMeta : 0);
					}
					if($wallH >= 3 and ($colHash & 3) === 0){
						$this->setBlock($out, $wx, $gy + $wallH + 1, $wz, Block::COBBLESTONE_WALL, ($colHash & 4) ? 1 : 0);
					}
				}
			}
			// Hidden loot chest tucked in NW corner
			$this->setBlock($out, $cx - 2, $gy + 1, $cz - 2, Block::CHEST, 3);
			$this->setBlock($out, $cx + 2, $gy + 1, $cz - 2, Block::TORCH, 5);
			return;
		}

		// Mossy Standing Stones & Traveler Camp (9x9)
		$pillarOffsets = [[-3, -2, 3], [3, -2, 4], [-2, 3, 2], [2, 2, 3]];
		foreach($pillarOffsets as $idx => [$px, $pz, $ph]){
			$wx = $cx + $px;
			$wz = $cz + $pz;
			$this->groundColumn($out, $wx, $gy, $wz, Block::MOSSY_COBBLESTONE, 0, 3);
			for($ly = 1; $ly <= $ph; ++$ly){
				$id = $ly === 1 ? Block::MOSSY_COBBLESTONE : Block::STONE_BRICK;
				$meta = $id === Block::STONE_BRICK ? (($idx + $ly) % 3) : 0;
				$this->setBlock($out, $wx, $gy + $ly, $wz, $id, $meta);
			}
			$this->setBlock($out, $wx, $gy + $ph + 1, $wz, Block::COBBLESTONE_WALL, 1);
		}
		// Central hearth & log benches
		$this->setBlock($out, $cx, $gy, $cz, Block::COBBLESTONE, 0);
		$this->setBlock($out, $cx, $gy + 1, $cz, Block::TORCH, 5);
		$this->setBlock($out, $cx - 1, $gy + 1, $cz, Block::STONE_SLAB, 3);
		$this->setBlock($out, $cx + 1, $gy + 1, $cz, Block::STONE_SLAB, 3);
		$this->setBlock($out, $cx, $gy + 1, $cz + 2, Block::LOG, 4);
		$this->setBlock($out, $cx + 1, $gy + 1, $cz + 2, Block::LOG, 4);
		$this->setBlock($out, $cx - 2, $gy + 1, $cz - 1, Block::CHEST, 5);
	}

	/**
	 * 6. Classic Underground Monster Dungeons (10x10 chunk grid, Y = 18..46).
	 */
	private function tryDungeon(ClippedChunkManager $out, ChunkManager $level, int $chunkX, int $chunkZ, int $seed, ?Normal $gen) : void{
		$region = 10;
		$rx = self::floorDiv($chunkX, $region);
		$rz = self::floorDiv($chunkZ, $region);
		$h = self::regionHash($rx, $rz, $seed, 0x66AABB);

		$ccx = $rx * $region + 2 + (abs($h) % ($region - 4));
		$ccz = $rz * $region + 2 + (abs($h >> 8) % ($region - 4));
		if(abs($chunkX - $ccx) > 1 or abs($chunkZ - $ccz) > 1){
			return;
		}

		$cx = ($ccx << 4) + 8;
		$cz = ($ccz << 4) + 8;
		[$surfY, $biome] = $this->sampleSurface($level, $cx, $cz, $gen);
		if($biome === Biome::OCEAN or $surfY < 56){
			return;
		}

		$dy = 18 + (abs($h >> 16) % 24);
		if($dy + 8 >= $surfY){
			return;
		}
		$hw = 3 + (($h >> 3) & 1); // 7x7 or 9x7
		$hd = 3;
		if(!$this->overlapsChunk($cx - $hw, $cz - $hd, $hw * 2 + 1, $hd * 2 + 1, $chunkX, $chunkZ)){
			return;
		}

		for($dx = -$hw; $dx <= $hw; ++$dx){
			for($dz = -$hd; $dz <= $hd; ++$dz){
				$wx = $cx + $dx;
				$wz = $cz + $dz;
				if(!$out->contains($wx, $wz)){
					continue;
				}
				$isWall = (abs($dx) === $hw or abs($dz) === $hd);
				for($ly = 0; $ly <= 5; ++$ly){
					$wy = $dy + $ly;
					$matHash = abs($wx * 13 + $wy * 7 + $wz * 29 + $h);
					if($ly === 0){
						$this->setBlock($out, $wx, $wy, $wz, ($matHash % 3 === 0) ? Block::MOSSY_COBBLESTONE : Block::COBBLESTONE, 0);
					}elseif($isWall and $ly <= 4){
						if($ly === 2 and $dx === 0 and $dz === -$hd){
							continue; // Leave occasional cave breach if any
						}
						$this->setBlock($out, $wx, $wy, $wz, ($matHash % 4 === 0) ? Block::MOSSY_COBBLESTONE : Block::COBBLESTONE, 0);
					}elseif($ly === 5){
						$this->setBlock($out, $wx, $wy, $wz, Block::COBBLESTONE, 0);
					}else{
						$this->setBlock($out, $wx, $wy, $wz, Block::AIR, 0);
					}
				}
			}
		}

		$this->setBlock($out, $cx, $dy + 1, $cz, Block::MONSTER_SPAWNER, 0);
		$this->setBlock($out, $cx - $hw + 1, $dy + 1, $cz, Block::CHEST, 5);
		if(($h & 1) === 0){
			$this->setBlock($out, $cx, $dy + 1, $cz + $hd - 1, Block::CHEST, 2);
		}
	}

	/**
	 * 7. Taiga Hunter Cabin (7x7, grounded stone base, spruce walls, hearth, chest & crafting bench).
	 */
	private function tryTaigaCabin(ClippedChunkManager $out, ChunkManager $level, int $chunkX, int $chunkZ, int $seed, ?Normal $gen) : void{
		$region = 14;
		$rx = self::floorDiv($chunkX, $region);
		$rz = self::floorDiv($chunkZ, $region);
		$h = self::regionHash($rx, $rz, $seed, 0x77CDEF);

		$ccx = $rx * $region + 3 + (abs($h) % ($region - 6));
		$ccz = $rz * $region + 3 + (abs($h >> 8) % ($region - 6));
		if(abs($chunkX - $ccx) > 1 or abs($chunkZ - $ccz) > 1){
			return;
		}
		if(VillagePopulator::hasVillageInRegion($ccx, $ccz, $seed)){
			return;
		}

		$ox = ($ccx << 4) + 4;
		$oz = ($ccz << 4) + 4;
		$w = 7;
		$d = 7;
		if(!$this->overlapsChunk($ox, $oz, $w, $d, $chunkX, $chunkZ)){
			return;
		}

		[, $biome] = $this->sampleSurface($level, $ox + 3, $oz + 3, $gen);
		if($biome !== Biome::TAIGA and $biome !== Biome::ICE_PLAINS){
			return;
		}
		$stats = $this->measureFootprint($level, $ox, $oz, $w, $d, $gen);
		if($stats === null or $stats[2] > 4){
			return;
		}
		$gy = $stats[0];
		if($gy < 64 or $gy > 90){
			return;
		}

		$this->clearVegetatedSpace($out, $ox, $gy, $oz, $w, 9, $d);

		for($lx = 0; $lx < $w; ++$lx){
			for($lz = 0; $lz < $d; ++$lz){
				$wx = $ox + $lx;
				$wz = $oz + $lz;
				if(!$out->contains($wx, $wz)){
					continue;
				}
				$this->groundColumn($out, $wx, $gy, $wz, Block::COBBLESTONE, 0, 12);
				$isEdge = ($lx === 0 or $lx === $w - 1 or $lz === 0 or $lz === $d - 1);
				$this->setBlock($out, $wx, $gy, $wz, $isEdge ? Block::COBBLESTONE : Block::PLANKS, $isEdge ? 0 : 1);

				$isCorner = (($lx === 0 or $lx === $w - 1) and ($lz === 0 or $lz === $d - 1));
				for($ly = 1; $ly <= 3; ++$ly){
					if($isCorner){
						$this->setBlock($out, $wx, $gy + $ly, $wz, Block::LOG, 1);
					}elseif($isEdge){
						if($lz === 0 and $lx === 3 and $ly <= 2){
							$this->setBlock($out, $wx, $gy + $ly, $wz, Block::AIR, 0);
						}elseif($ly === 2 and (($lx === 3 and $lz === $d - 1) or ($lz === 3 and ($lx === 0 or $lx === $w - 1)))){
							$this->setBlock($out, $wx, $gy + $ly, $wz, Block::GLASS_PANE, 0);
						}else{
							$this->setBlock($out, $wx, $gy + $ly, $wz, Block::PLANKS, 1);
						}
					}else{
						$this->setBlock($out, $wx, $gy + $ly, $wz, Block::AIR, 0);
					}
				}
			}
		}

		// Pitched spruce stair roof + stone chimney
		for($lx = 0; $lx < $w; ++$lx){
			for($lz = 0; $lz < $d; ++$lz){
				$wx = $ox + $lx;
				$wz = $oz + $lz;
				if($lx === 0 or $lx === $w - 1){
					$this->setBlock($out, $wx, $gy + 4, $wz, Block::SPRUCE_WOOD_STAIRS, $lx === 0 ? 0 : 1);
				}elseif($lx === 1 or $lx === $w - 2){
					$this->setBlock($out, $wx, $gy + 4, $wz, Block::PLANKS, 1);
					$this->setBlock($out, $wx, $gy + 5, $wz, Block::SPRUCE_WOOD_STAIRS, $lx === 1 ? 0 : 1);
				}elseif($lx === 2 or $lx === $w - 3){
					$this->setBlock($out, $wx, $gy + 5, $wz, Block::PLANKS, 1);
					$this->setBlock($out, $wx, $gy + 6, $wz, Block::SPRUCE_WOOD_STAIRS, $lx === 2 ? 0 : 1);
				}else{
					$this->setBlock($out, $wx, $gy + 6, $wz, Block::WOODEN_SLAB, 1);
				}
			}
		}
		for($cy = 1; $cy <= 7; ++$cy){
			$this->setBlock($out, $ox + $w - 2, $gy + $cy, $oz + $d - 2, Block::COBBLESTONE, 0);
		}
		$this->setBlock($out, $ox + 3, $gy + 1, $oz, Block::WOODEN_DOOR_BLOCK, 1);
		$this->setBlock($out, $ox + 3, $gy + 2, $oz, Block::WOODEN_DOOR_BLOCK, 8);
		$this->setBlock($out, $ox + 1, $gy + 1, $oz + $d - 2, Block::CHEST, 2);
		$this->setBlock($out, $ox + 2, $gy + 1, $oz + $d - 2, Block::CRAFTING_TABLE, 0);
		$this->setBlock($out, $ox + $w - 3, $gy + 1, $oz + $d - 2, Block::FURNACE, 2);
		$this->setBlock($out, $ox + 3, $gy + 3, $oz + 1, Block::TORCH, 3);
	}

	/**
	 * 8. Forest Mossy Shrine (7x7 overgrown stone brick ruins with brazier & buried chest).
	 */
	private function tryForestShrine(ClippedChunkManager $out, ChunkManager $level, int $chunkX, int $chunkZ, int $seed, ?Normal $gen) : void{
		$region = 14;
		$rx = self::floorDiv($chunkX, $region);
		$rz = self::floorDiv($chunkZ, $region);
		$h = self::regionHash($rx, $rz, $seed, 0x88E1F2);

		$ccx = $rx * $region + 3 + (abs($h) % ($region - 6));
		$ccz = $rz * $region + 3 + (abs($h >> 8) % ($region - 6));
		if(abs($chunkX - $ccx) > 1 or abs($chunkZ - $ccz) > 1){
			return;
		}
		if(VillagePopulator::hasVillageInRegion($ccx, $ccz, $seed)){
			return;
		}

		$ox = ($ccx << 4) + 4;
		$oz = ($ccz << 4) + 4;
		$w = 7;
		$d = 7;
		if(!$this->overlapsChunk($ox, $oz, $w, $d, $chunkX, $chunkZ)){
			return;
		}

		[, $biome] = $this->sampleSurface($level, $ox + 3, $oz + 3, $gen);
		if($biome !== Biome::FOREST and $biome !== Biome::BIRCH_FOREST and $biome !== Biome::PLAINS){
			return;
		}
		$stats = $this->measureFootprint($level, $ox, $oz, $w, $d, $gen);
		if($stats === null or $stats[2] > 4){
			return;
		}
		$gy = $stats[0];
		if($gy < 64 or $gy > 88){
			return;
		}

		$this->clearVegetatedSpace($out, $ox, $gy, $oz, $w, 8, $d);

		for($lx = 0; $lx < $w; ++$lx){
			for($lz = 0; $lz < $d; ++$lz){
				$wx = $ox + $lx;
				$wz = $oz + $lz;
				if(!$out->contains($wx, $wz)){
					continue;
				}
				$this->groundColumn($out, $wx, $gy, $wz, Block::COBBLESTONE, 0, 12);
				$mh = abs($wx * 11 + $wz * 23 + $h);
				$floorMeta = ($mh % 4 === 0) ? 1 : (($mh % 3 === 0) ? 2 : 0); // mossy / cracked / normal brick
				$this->setBlock($out, $wx, $gy, $wz, Block::STONE_BRICK, $floorMeta);
			}
		}

		// Corner pillars with carved caps
		foreach([[1, 1], [5, 1], [1, 5], [5, 5]] as [$px, $pz]){
			$wx = $ox + $px;
			$wz = $oz + $pz;
			$this->setBlock($out, $wx, $gy + 1, $wz, Block::STONE_BRICK, 1);
			$this->setBlock($out, $wx, $gy + 2, $wz, Block::STONE_BRICK, 2);
			$this->setBlock($out, $wx, $gy + 3, $wz, Block::STONE_BRICK, 3);
			$this->setBlock($out, $wx, $gy + 4, $wz, Block::STONE_SLAB, 5);
		}
		// Central altar & hidden mossy treasure underneath
		$cx = $ox + 3;
		$cz = $oz + 3;
		$this->setBlock($out, $cx, $gy - 1, $cz, Block::CHEST, 2);
		$this->setBlock($out, $cx, $gy, $cz, Block::MOSSY_COBBLESTONE, 0);
		$this->setBlock($out, $cx, $gy + 1, $cz, Block::STONE_BRICK, 3);
		$this->setBlock($out, $cx, $gy + 2, $cz, Block::TORCH, 5);
	}

	/**
	 * 9. Mountain Miner Outpost (7x7 ore-prospector camp on high foothills & mountain shelves).
	 */
	private function tryMountainOutpost(ClippedChunkManager $out, ChunkManager $level, int $chunkX, int $chunkZ, int $seed, ?Normal $gen) : void{
		$region = 12;
		$rx = self::floorDiv($chunkX, $region);
		$rz = self::floorDiv($chunkZ, $region);
		$h = self::regionHash($rx, $rz, $seed, 0x99F3A4);

		$ccx = $rx * $region + 2 + (abs($h) % ($region - 4));
		$ccz = $rz * $region + 2 + (abs($h >> 8) % ($region - 4));
		if(abs($chunkX - $ccx) > 1 or abs($chunkZ - $ccz) > 1){
			return;
		}

		$ox = ($ccx << 4) + 4;
		$oz = ($ccz << 4) + 4;
		$w = 7;
		$d = 7;
		if(!$this->overlapsChunk($ox, $oz, $w, $d, $chunkX, $chunkZ)){
			return;
		}

		[, $biome] = $this->sampleSurface($level, $ox + 3, $oz + 3, $gen);
		if($biome !== Biome::MOUNTAINS and $biome !== Biome::SMALL_MOUNTAINS){
			return;
		}
		$stats = $this->measureFootprint($level, $ox, $oz, $w, $d, $gen);
		if($stats === null or $stats[2] > 5){
			return;
		}
		$gy = $stats[0];
		if($gy < 72 or $gy > 106){
			return;
		}

		$this->clearVegetatedSpace($out, $ox, $gy, $oz, $w, 7, $d);

		for($lx = 0; $lx < $w; ++$lx){
			for($lz = 0; $lz < $d; ++$lz){
				$wx = $ox + $lx;
				$wz = $oz + $lz;
				if(!$out->contains($wx, $wz)){
					continue;
				}
				$this->groundColumn($out, $wx, $gy, $wz, Block::COBBLESTONE, 0, 12);
				$mh = abs($wx * 17 + $wz * 13 + $h);
				$this->setBlock($out, $wx, $gy, $wz, ($mh % 3 === 0) ? Block::GRAVEL : Block::COBBLESTONE, 0);
			}
		}

		// Timber support canopy
		foreach([[1, 1], [5, 1], [1, 5], [5, 5]] as [$px, $pz]){
			for($ly = 1; $ly <= 3; ++$ly){
				$this->setBlock($out, $ox + $px, $gy + $ly, $oz + $pz, Block::FENCE, 0);
			}
		}
		for($lx = 1; $lx <= 5; ++$lx){
			for($lz = 1; $lz <= 5; ++$lz){
				$this->setBlock($out, $ox + $lx, $gy + 4, $oz + $lz, Block::WOODEN_SLAB, 0);
			}
		}
		// Rails, furnace, chest, torch
		for($rxOff = 0; $rxOff <= 4; ++$rxOff){
			$this->setBlock($out, $ox + 1 + $rxOff, $gy + 1, $oz + 3, Block::RAIL, 1);
		}
		$this->setBlock($out, $ox + 2, $gy + 1, $oz + 1, Block::FURNACE, 3);
		$this->setBlock($out, $ox + 3, $gy + 1, $oz + 1, Block::CHEST, 3);
		$this->setBlock($out, $ox + 4, $gy + 1, $oz + 1, Block::CRAFTING_TABLE, 0);
		$this->setBlock($out, $ox + 1, $gy + 2, $oz + 1, Block::TORCH, 5);
		$this->setBlock($out, $ox + 5, $gy + 2, $oz + 5, Block::TORCH, 5);
	}
}
