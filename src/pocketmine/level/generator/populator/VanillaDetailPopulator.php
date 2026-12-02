<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\level\generator\populator;

use pocketmine\block\Block;
use pocketmine\block\BlockFactory;
use pocketmine\block\DoublePlant;
use pocketmine\block\Stone;
use pocketmine\block\Wood;
use pocketmine\level\biome\Biome;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\object\BigTree;
use pocketmine\level\generator\object\OakTree;
use pocketmine\level\generator\object\SpruceTree;
use pocketmine\utils\Random;
use function abs;
use function count;
use function min;

/**
 * Adds grounded, natural vanilla micro-details (fallen logs, fieldstones, swamp trees,
 * giant mushrooms, snowy pines & ice formations, meadow clusters, sugar cane, ferns,
 * lily pads, desert outcrops, cacti) clipped cleanly per chunk and strictly under Y=127.
 */
class VanillaDetailPopulator extends Populator{

	private const DP_SUNFLOWER = 0;
	private const DP_LILAC = 1;
	private const DP_TALL_GRASS = 2;
	private const DP_LARGE_FERN = 3;
	private const DP_ROSE_BUSH = 4;
	private const DP_PEONY = 5;

	/** @var ChunkManager */
	private $level;

	private static function chunkSeed(int $x, int $z, int $seed, int $salt) : int{
		$h = (($x * 374761393) ^ ($z * 668265263) ^ ($seed & 0xffffffff) ^ ($salt * 2654435761)) & 0x7fffffff;
		return ($h ^ ($h >> 15)) & 0x7fffffff;
	}

	private function setBlock(ChunkManager $target, int $x, int $y, int $z, int $id, int $data = 0) : void{
		if($y <= 1 or $y >= 126){
			return;
		}
		$target->setBlockIdAt($x, $y, $z, $id);
		if($data !== 0){
			$target->setBlockDataAt($x, $y, $z, $data);
		}
	}

	public function populate(ChunkManager $level, int $chunkX, int $chunkZ, Random $random) : void{
		$this->level = $level;
		$chunk = $level->getChunk($chunkX, $chunkZ);
		if($chunk === null){
			return;
		}

		$seed = $level->getSeed();
		$clipped = new ClippedChunkManager($level, $chunkX, $chunkZ);
		$baseX = $chunkX << 4;
		$baseZ = $chunkZ << 4;

		// 1. Multi-block features evaluated deterministically across 3x3 neighbors & clipped to target chunk
		for($nx = $chunkX - 1; $nx <= $chunkX + 1; ++$nx){
			for($nz = $chunkZ - 1; $nz <= $chunkZ + 1; ++$nz){
				$nChunk = $level->getChunk($nx, $nz);
				if($nChunk === null){
					continue;
				}
				$nBaseX = $nx << 4;
				$nBaseZ = $nz << 4;
				$nBiome = $nChunk->getBiomeId(7, 7);
				$nr = new Random(self::chunkSeed($nx, $nz, $seed, 0xD37A11));

				switch($nBiome){
					case Biome::FOREST:
					case Biome::BIRCH_FOREST:
						$wood = $nBiome === Biome::BIRCH_FOREST ? Wood::BIRCH : Wood::OAK;
						if($nr->nextBoundedInt(6) === 0){
							$this->tryPlaceBigOak($clipped, $nBaseX, $nBaseZ, new Random(self::chunkSeed($nx, $nz, $seed, 0x101)));
						}
						if($nr->nextBoundedInt(5) === 0){
							$this->tryFallenLog($clipped, $nBaseX, $nBaseZ, new Random(self::chunkSeed($nx, $nz, $seed, 0x102)), $wood);
						}
						if($nr->nextBoundedInt(3) === 0){
							$this->tryUndergrowthShrub($clipped, $nBaseX, $nBaseZ, new Random(self::chunkSeed($nx, $nz, $seed, 0x103)), $wood);
						}
						if($nr->nextBoundedInt(8) === 0){
							$this->tryMossyOutcrop($clipped, $nBaseX, $nBaseZ, new Random(self::chunkSeed($nx, $nz, $seed, 0x104)), false);
						}
						break;

					case Biome::PLAINS:
						if($nr->nextBoundedInt(12) === 0){
							$this->tryPlaceBigOak($clipped, $nBaseX, $nBaseZ, new Random(self::chunkSeed($nx, $nz, $seed, 0x201)));
						}
						if($nr->nextBoundedInt(9) === 0){
							$this->tryUndergrowthShrub($clipped, $nBaseX, $nBaseZ, new Random(self::chunkSeed($nx, $nz, $seed, 0x202)), Wood::OAK);
						}
						if($nr->nextBoundedInt(10) === 0){
							$this->tryMossyOutcrop($clipped, $nBaseX, $nBaseZ, new Random(self::chunkSeed($nx, $nz, $seed, 0x203)), false);
						}
						break;

					case Biome::TAIGA:
						if($nr->nextBoundedInt(6) === 0){
							$this->tryMossyOutcrop($clipped, $nBaseX, $nBaseZ, new Random(self::chunkSeed($nx, $nz, $seed, 0x301)), false);
						}
						if($nr->nextBoundedInt(5) === 0){
							$this->tryFallenLog($clipped, $nBaseX, $nBaseZ, new Random(self::chunkSeed($nx, $nz, $seed, 0x302)), Wood::SPRUCE);
						}
						if($nr->nextBoundedInt(6) === 0){
							$this->tryUndergrowthShrub($clipped, $nBaseX, $nBaseZ, new Random(self::chunkSeed($nx, $nz, $seed, 0x303)), Wood::SPRUCE);
						}
						break;

					case Biome::ICE_PLAINS:
						if($nr->nextBoundedInt(3) === 0){
							$this->trySnowySpruce($clipped, $nBaseX, $nBaseZ, new Random(self::chunkSeed($nx, $nz, $seed, 0x401)));
						}
						if($nr->nextBoundedInt(6) === 0){
							$this->tryMossyOutcrop($clipped, $nBaseX, $nBaseZ, new Random(self::chunkSeed($nx, $nz, $seed, 0x402)), true);
						}
						if($nr->nextBoundedInt(16) === 0){
							$this->tryIceSpireCluster($clipped, $nBaseX, $nBaseZ, new Random(self::chunkSeed($nx, $nz, $seed, 0x403)));
						}
						if($nr->nextBoundedInt(6) === 0){
							$this->trySnowShrub($clipped, $nBaseX, $nBaseZ, new Random(self::chunkSeed($nx, $nz, $seed, 0x404)));
						}
						break;

					case Biome::SWAMP:
						$this->placeSwampTreesAndVines($clipped, $nBaseX, $nBaseZ, new Random(self::chunkSeed($nx, $nz, $seed, 0x501)));
						if($nr->nextBoundedInt(7) === 0){
							$this->tryGiantMushroom($clipped, $nBaseX, $nBaseZ, new Random(self::chunkSeed($nx, $nz, $seed, 0x502)));
						}
						break;

					case Biome::SMALL_MOUNTAINS:
						if($nr->nextBoundedInt(3) === 0){
							$this->tryAlpineSpruce($clipped, $nBaseX, $nBaseZ, new Random(self::chunkSeed($nx, $nz, $seed, 0x601)));
						}
						if($nr->nextBoundedInt(7) === 0){
							$this->tryMossyOutcrop($clipped, $nBaseX, $nBaseZ, new Random(self::chunkSeed($nx, $nz, $seed, 0x602)), false);
						}
						break;

					case Biome::MOUNTAINS:
						if($nr->nextBoundedInt(4) === 0){
							$this->tryAlpineSpruce($clipped, $nBaseX, $nBaseZ, new Random(self::chunkSeed($nx, $nz, $seed, 0x701)));
						}
						if($nr->nextBoundedInt(8) === 0){
							$this->tryMossyOutcrop($clipped, $nBaseX, $nBaseZ, new Random(self::chunkSeed($nx, $nz, $seed, 0x702)), false);
						}
						break;

					case Biome::DESERT:
						if($nr->nextBoundedInt(9) === 0){
							$this->trySandstoneOutcrop($clipped, $nBaseX, $nBaseZ, new Random(self::chunkSeed($nx, $nz, $seed, 0x801)));
						}
						break;
				}
			}
		}

		// 2. Single-column / tight-patch ground scatter strictly inside ($chunkX, $chunkZ) with per-column biome check
		$biomeCounts = [];
		for($lx = 0; $lx < 16; ++$lx){
			for($lz = 0; $lz < 16; ++$lz){
				$bid = $chunk->getBiomeId($lx, $lz);
				$biomeCounts[$bid] = true;
			}
		}

		if(isset($biomeCounts[Biome::FOREST]) or isset($biomeCounts[Biome::BIRCH_FOREST])){
			if($random->nextBoundedInt(4) === 0){
				$this->tryDoublePlantGrove($clipped, $baseX, $baseZ, $random, [self::DP_LILAC, self::DP_ROSE_BUSH, self::DP_PEONY]);
			}
			$this->scatterMushrooms($clipped, $baseX, $baseZ, $random, 3);
		}
		if(isset($biomeCounts[Biome::PLAINS])){
			if($random->nextBoundedInt(5) === 0){
				$this->tryDoublePlantGrove($clipped, $baseX, $baseZ, $random, [self::DP_SUNFLOWER, self::DP_TALL_GRASS]);
			}
			if($random->nextBoundedInt(16) === 0){
				$this->tryPumpkinPatch($clipped, $baseX, $baseZ, $random);
			}
		}
		if(isset($biomeCounts[Biome::TAIGA])){
			$this->scatterFerns($clipped, $baseX, $baseZ, $random, 6);
			$this->scatterMushrooms($clipped, $baseX, $baseZ, $random, 3);
		}
		if(isset($biomeCounts[Biome::SMALL_MOUNTAINS])){
			$this->scatterFerns($clipped, $baseX, $baseZ, $random, 3);
		}
		if(isset($biomeCounts[Biome::SWAMP])){
			$this->scatterLilyPads($clipped, $baseX, $baseZ, $random, 5);
			$this->scatterMushrooms($clipped, $baseX, $baseZ, $random, 2);
		}
		if(isset($biomeCounts[Biome::DESERT])){
			$this->scatterDesertDetails($clipped, $baseX, $baseZ, $random);
		}

		// Coastal & riverbank reeds across mild/wet columns
		if(!isset($biomeCounts[Biome::OCEAN]) or count($biomeCounts) > 1){
			$this->scatterSugarCane($clipped, $baseX, $baseZ, $random, isset($biomeCounts[Biome::SWAMP]) ? 5 : 2);
		}
	}

	private function getColumnBiome(int $x, int $z) : int{
		$chunk = $this->level->getChunk($x >> 4, $z >> 4);
		return $chunk !== null ? $chunk->getBiomeId($x & 0x0f, $z & 0x0f) : -1;
	}

	private function getSurfaceY(int $x, int $z) : int{
		$chunk = $this->level->getChunk($x >> 4, $z >> 4);
		if($chunk === null){
			return -1;
		}
		// Smooth natural height-range lookup ignoring vegetation & giant mushroom blocks
		$maxY = min(124, $this->level->getWorldHeight() - 2);
		$start = min($maxY, $chunk->getHighestBlockAt($x & 0x0f, $z & 0x0f) + 1);
		for($y = $start; $y >= 40; --$y){
			$id = $this->level->getBlockIdAt($x, $y, $z);
			if(
				$id !== Block::AIR and
				$id !== Block::LEAVES and
				$id !== Block::LEAVES2 and
				$id !== Block::LOG and
				$id !== Block::SNOW_LAYER and
				$id !== Block::TALL_GRASS and
				$id !== Block::VINE and
				$id !== Block::RED_MUSHROOM_BLOCK and
				$id !== Block::BROWN_MUSHROOM_BLOCK
			){
				return $y;
			}
		}
		return -1;
	}

	private function hasTreeClearance(int $x, int $y, int $z, int $heightCheck = 6) : bool{
		for($yy = 1; $yy <= $heightCheck; ++$yy){
			$id = $this->level->getBlockIdAt($x, $y + $yy, $z);
			if(
				$id !== Block::AIR and
				$id !== Block::LEAVES and
				$id !== Block::LEAVES2 and
				$id !== Block::LOG and
				$id !== Block::SNOW_LAYER and
				$id !== Block::TALL_GRASS and
				$id !== Block::VINE
			){
				return false;
			}
		}
		return true;
	}

	private function tryPlaceBigOak(ClippedChunkManager $out, int $baseX, int $baseZ, Random $random) : void{
		$x = $baseX + $random->nextRange(3, 12);
		$z = $baseZ + $random->nextRange(3, 12);
		$b = $this->getColumnBiome($x, $z);
		if($b !== Biome::FOREST and $b !== Biome::BIRCH_FOREST and $b !== Biome::PLAINS){
			return;
		}
		$y = $this->getSurfaceY($x, $z);
		if($y <= 62 or $y >= 106){
			return;
		}
		$ground = $this->level->getBlockIdAt($x, $y, $z);
		if(($ground === Block::GRASS or $ground === Block::DIRT or $ground === Block::PODZOL) and $this->hasTreeClearance($x, $y, $z, 10)){
			$tree = new BigTree();
			$tree->treeHeight = $random->nextRange(9, 13);
			if($y + 1 + $tree->treeHeight + 4 < $this->level->getWorldHeight()){
				$tree->placeObject($out, $x, $y + 1, $z, $random);
			}
		}
	}

	private function tryAlpineSpruce(ClippedChunkManager $out, int $baseX, int $baseZ, Random $random) : void{
		$x = $baseX + $random->nextRange(2, 13);
		$z = $baseZ + $random->nextRange(2, 13);
		$b = $this->getColumnBiome($x, $z);
		if($b !== Biome::MOUNTAINS and $b !== Biome::SMALL_MOUNTAINS){
			return;
		}
		$y = $this->getSurfaceY($x, $z);
		if($y <= 63 or $y >= 99){
			return;
		}
		$ground = $this->level->getBlockIdAt($x, $y, $z);
		if(($ground === Block::GRASS or $ground === Block::DIRT or $ground === Block::PODZOL) and $this->hasTreeClearance($x, $y, $z, 8)){
			$tree = new SpruceTree();
			$tree->placeObject($out, $x, $y + 1, $z, $random);
		}
	}

	private function trySnowySpruce(ClippedChunkManager $out, int $baseX, int $baseZ, Random $random) : void{
		$x = $baseX + $random->nextRange(2, 13);
		$z = $baseZ + $random->nextRange(2, 13);
		if($this->getColumnBiome($x, $z) !== Biome::ICE_PLAINS){
			return;
		}
		$y = $this->getSurfaceY($x, $z);
		if($y <= 62 or $y >= 98){
			return;
		}
		$ground = $this->level->getBlockIdAt($x, $y, $z);
		if($ground !== Block::GRASS and $ground !== Block::DIRT and $ground !== Block::SNOW_BLOCK){
			return;
		}
		if($this->hasTreeClearance($x, $y, $z, 8)){
			$tree = new SpruceTree();
			if($ground === Block::SNOW_BLOCK){
				$this->setBlock($out, $x, $y, $z, Block::DIRT, 0);
			}
			$tree->placeObject($out, $x, $y + 1, $z, $random);
			// Light snow dusting on top of spruce foliage tips (coordinate-deterministic)
			for($dx = -2; $dx <= 2; ++$dx){
				for($dz = -2; $dz <= 2; ++$dz){
					$wx = $x + $dx;
					$wz = $z + $dz;
					if(!$out->contains($wx, $wz)){
						continue;
					}
					for($yy = $y + 10; $yy >= $y + 3; --$yy){
						$id = $out->getBlockIdAt($wx, $yy, $wz);
						if($id === Block::LEAVES and $out->getBlockIdAt($wx, $yy + 1, $wz) === Block::AIR){
							if((abs($wx * 19 + $wz * 37 + $yy) % 3) !== 0){
								$this->setBlock($out, $wx, $yy + 1, $wz, Block::SNOW_LAYER, 0);
							}
							break;
						}
					}
				}
			}
		}
	}

	private function tryIceSpireCluster(ClippedChunkManager $out, int $baseX, int $baseZ, Random $random) : void{
		$cx = $baseX + $random->nextRange(4, 11);
		$cz = $baseZ + $random->nextRange(4, 11);
		if($this->getColumnBiome($cx, $cz) !== Biome::ICE_PLAINS){
			return;
		}
		$cy = $this->getSurfaceY($cx, $cz);
		if($cy < 63 or $cy > 88){
			return;
		}
		$g = $this->level->getBlockIdAt($cx, $cy, $cz);
		if($g !== Block::GRASS and $g !== Block::SNOW_BLOCK){
			return;
		}

		// Natural wind-carved packed-ice spire surrounded by 2-block icy skirt
		$spireH = $random->nextRange(4, 7);
		for($dx = -1; $dx <= 1; ++$dx){
			for($dz = -1; $dz <= 1; ++$dz){
				$wx = $cx + $dx;
				$wz = $cz + $dz;
				$gy = $this->getSurfaceY($wx, $wz);
				if($gy < $cy - 1 or $gy > $cy + 1){
					continue;
				}
				$isCenter = ($dx === 0 and $dz === 0);
				$isDiagonal = (abs($dx) === 1 and abs($dz) === 1);
				if($isDiagonal and $random->nextBoolean()){
					continue;
				}
				$colH = $isCenter ? $spireH : ($isDiagonal ? 1 : $random->nextRange(2, 3));
				$this->setBlock($out, $wx, $gy, $wz, Block::PACKED_ICE, 0);
				for($ly = 1; $ly <= $colH; ++$ly){
					$mat = ($ly === $colH and $isCenter) ? Block::ICE : Block::PACKED_ICE;
					$this->setBlock($out, $wx, $gy + $ly, $wz, $mat, 0);
				}
			}
		}
	}

	private function trySnowShrub(ClippedChunkManager $out, int $baseX, int $baseZ, Random $random) : void{
		$cx = $baseX + $random->nextRange(3, 12);
		$cz = $baseZ + $random->nextRange(3, 12);
		if($this->getColumnBiome($cx, $cz) !== Biome::ICE_PLAINS){
			return;
		}
		$cy = $this->getSurfaceY($cx, $cz);
		if($cy <= 62 or $cy >= 100){
			return;
		}
		$g = $this->level->getBlockIdAt($cx, $cy, $cz);
		if($g !== Block::GRASS and $g !== Block::DIRT and $g !== Block::SNOW_BLOCK){
			return;
		}
		$this->setBlock($out, $cx, $cy + 1, $cz, Block::LOG, Wood::SPRUCE);
		$this->setBlock($out, $cx, $cy + 2, $cz, Block::LEAVES, Wood::SPRUCE);
		$this->setBlock($out, $cx, $cy + 3, $cz, Block::SNOW_LAYER, 0);
		foreach([[1, 0], [-1, 0], [0, 1], [0, -1]] as [$ox, $oz]){
			if($random->nextBoundedInt(3) === 0){
				continue;
			}
			$lx = $cx + $ox;
			$lz = $cz + $oz;
			if($this->getSurfaceY($lx, $lz) === $cy){
				$this->setBlock($out, $lx, $cy + 1, $lz, Block::LEAVES, Wood::SPRUCE);
				$this->setBlock($out, $lx, $cy + 2, $lz, Block::SNOW_LAYER, 0);
			}
		}
	}

	private function tryFallenLog(ClippedChunkManager $out, int $baseX, int $baseZ, Random $random, int $woodType) : void{
		$horizontal = $random->nextBoolean();
		$length = $random->nextRange(3, 4);
		$sx = $baseX + $random->nextRange(3, 10);
		$sz = $baseZ + $random->nextRange(3, 10);
		$dx = $horizontal ? 1 : 0;
		$dz = $horizontal ? 0 : 1;

		$baseY = $this->getSurfaceY($sx, $sz);
		if($baseY <= 62 or $baseY >= 106){
			return;
		}

		for($i = 0; $i < $length; ++$i){
			$px = $sx + $dx * $i;
			$pz = $sz + $dz * $i;
			$gy = $this->getSurfaceY($px, $pz);
			if($gy !== $baseY){
				return;
			}
			$below = $this->level->getBlockIdAt($px, $baseY, $pz);
			if($below !== Block::GRASS and $below !== Block::DIRT and $below !== Block::PODZOL){
				return;
			}
			$above = $this->level->getBlockIdAt($px, $baseY + 1, $pz);
			if($above !== Block::AIR and $above !== Block::TALL_GRASS and $above !== Block::SNOW_LAYER){
				return;
			}
		}

		$logMeta = $woodType | ($horizontal ? 4 : 8);
		for($i = 0; $i < $length; ++$i){
			$px = $sx + $dx * $i;
			$pz = $sz + $dz * $i;
			$this->setBlock($out, $px, $baseY + 1, $pz, Block::LOG, $logMeta);
			if($random->nextBoundedInt(3) === 0 and $this->level->getBlockIdAt($px, $baseY + 2, $pz) === Block::AIR){
				$this->setBlock($out, $px, $baseY + 2, $pz, $random->nextBoolean() ? Block::BROWN_MUSHROOM : Block::RED_MUSHROOM, 0);
			}
		}

		if($random->nextBoundedInt(3) === 0){
			$stumpX = $sx - $dx * 2;
			$stumpZ = $sz - $dz * 2;
			if($this->getSurfaceY($stumpX, $stumpZ) === $baseY and $this->level->getBlockIdAt($stumpX, $baseY + 1, $stumpZ) === Block::AIR){
				$this->setBlock($out, $stumpX, $baseY + 1, $stumpZ, Block::LOG, $woodType);
			}
		}
	}

	private function tryMossyOutcrop(ClippedChunkManager $out, int $baseX, int $baseZ, Random $random, bool $snowy) : void{
		$cx = $baseX + $random->nextRange(3, 12);
		$cz = $baseZ + $random->nextRange(3, 12);
		$cy = $this->getSurfaceY($cx, $cz);
		if($cy <= 62 or $cy >= 106){
			return;
		}
		$g = $this->level->getBlockIdAt($cx, $cy, $cz);
		if($g !== Block::GRASS and $g !== Block::PODZOL and $g !== Block::DIRT and $g !== Block::SNOW_BLOCK){
			return;
		}

		for($dx = -1; $dx <= 1; ++$dx){
			for($dz = -1; $dz <= 1; ++$dz){
				if(abs($dx) === 1 and abs($dz) === 1 and $random->nextBoolean()){
					continue;
				}
				$px = $cx + $dx;
				$pz = $cz + $dz;
				$gy = $this->getSurfaceY($px, $pz);
				if($gy < $cy - 1 or $gy > $cy + 1){
					continue;
				}
				if($snowy){
					$rockId = $random->nextBoundedInt(4) === 0 ? Block::PACKED_ICE : Block::STONE;
					$rockData = $rockId === Block::STONE && $random->nextBoolean() ? Stone::ANDESITE : 0;
				}else{
					$rockId = $random->nextBoundedInt(3) === 0 ? Block::MOSSY_COBBLESTONE : Block::STONE;
					$rockData = $rockId === Block::STONE && $random->nextBoolean() ? Stone::ANDESITE : 0;
				}
				$this->setBlock($out, $px, $gy, $pz, $rockId, $rockData);
				if(($dx === 0 and $dz === 0) or ($random->nextBoundedInt(3) === 0 and $this->level->getBlockIdAt($px, $gy + 1, $pz) === Block::AIR)){
					$this->setBlock($out, $px, $gy + 1, $pz, $rockId, $rockData);
					if($snowy and $this->level->getBlockIdAt($px, $gy + 2, $pz) === Block::AIR){
						$this->setBlock($out, $px, $gy + 2, $pz, Block::SNOW_LAYER, 0);
					}
				}
			}
		}
	}

	private function trySandstoneOutcrop(ClippedChunkManager $out, int $baseX, int $baseZ, Random $random) : void{
		$cx = $baseX + $random->nextRange(3, 12);
		$cz = $baseZ + $random->nextRange(3, 12);
		if($this->getColumnBiome($cx, $cz) !== Biome::DESERT){
			return;
		}
		$cy = $this->getSurfaceY($cx, $cz);
		if($cy <= 63 or $cy >= 100){
			return;
		}
		if($this->level->getBlockIdAt($cx, $cy, $cz) !== Block::SAND){
			return;
		}
		// Wind-eroded stepped sandstone spire/rock
		for($dx = -1; $dx <= 1; ++$dx){
			for($dz = -1; $dz <= 1; ++$dz){
				if(abs($dx) === 1 and abs($dz) === 1 and $random->nextBoolean()){
					continue;
				}
				$px = $cx + $dx;
				$pz = $cz + $dz;
				$gy = $this->getSurfaceY($px, $pz);
				if($gy < $cy - 1 or $gy > $cy + 1){
					continue;
				}
				$this->setBlock($out, $px, $gy, $pz, Block::SANDSTONE, 0);
				if(($dx === 0 and $dz === 0) or $random->nextBoundedInt(3) === 0){
					$this->setBlock($out, $px, $gy + 1, $pz, Block::SANDSTONE, 0);
					if($dx === 0 and $dz === 0 and $random->nextBoolean()){
						$this->setBlock($out, $px, $gy + 2, $pz, Block::SANDSTONE, 2);
					}
				}
			}
		}
	}

	private function tryUndergrowthShrub(ClippedChunkManager $out, int $baseX, int $baseZ, Random $random, int $woodType) : void{
		$cx = $baseX + $random->nextRange(3, 12);
		$cz = $baseZ + $random->nextRange(3, 12);
		$cy = $this->getSurfaceY($cx, $cz);
		if($cy <= 62 or $cy >= 105){
			return;
		}
		$g = $this->level->getBlockIdAt($cx, $cy, $cz);
		if($g !== Block::GRASS and $g !== Block::DIRT and $g !== Block::PODZOL){
			return;
		}
		if($this->level->getBlockIdAt($cx, $cy + 1, $cz) !== Block::AIR){
			return;
		}

		$this->setBlock($out, $cx, $cy + 1, $cz, Block::LOG, $woodType);
		if($this->level->getBlockIdAt($cx, $cy + 2, $cz) === Block::AIR){
			$this->setBlock($out, $cx, $cy + 2, $cz, Block::LEAVES, $woodType);
		}
		foreach([[1, 0], [-1, 0], [0, 1], [0, -1]] as [$ox, $oz]){
			if($random->nextBoundedInt(3) === 0){
				continue;
			}
			$lx = $cx + $ox;
			$lz = $cz + $oz;
			if($this->getSurfaceY($lx, $lz) === $cy and $this->level->getBlockIdAt($lx, $cy + 1, $lz) === Block::AIR){
				$this->setBlock($out, $lx, $cy + 1, $lz, Block::LEAVES, $woodType);
			}
		}
	}

	private function placeSwampTreesAndVines(ClippedChunkManager $out, int $baseX, int $baseZ, Random $random) : void{
		$attempts = 1 + $random->nextBoundedInt(2);
		for($i = 0; $i < $attempts; ++$i){
			$tx = $baseX + $random->nextRange(3, 12);
			$tz = $baseZ + $random->nextRange(3, 12);
			if($this->getColumnBiome($tx, $tz) !== Biome::SWAMP){
				continue;
			}
			$ty = $this->getSurfaceY($tx, $tz);
			if($ty < 62 or $ty >= 82){
				continue;
			}
			$below = $this->level->getBlockIdAt($tx, $ty, $tz);
			if($below !== Block::GRASS and $below !== Block::DIRT){
				continue;
			}
			$oak = new OakTree();
			if(!$this->hasTreeClearance($tx, $ty, $tz, 6)){
				continue;
			}
			$oak->placeObject($out, $tx, $ty + 1, $tz, $random);
			$vineSeed = self::chunkSeed($tx, $tz, $this->level->getSeed(), 0x5612);

			$vineChecks = [[-1, 0, 2], [1, 0, 8], [0, -1, 4], [0, 1, 1]];
			for($yy = $ty + 4; $yy <= $ty + 6; ++$yy){
				for($dx = -2; $dx <= 2; ++$dx){
					for($dz = -2; $dz <= 2; ++$dz){
						if($out->getBlockIdAt($tx + $dx, $yy, $tz + $dz) !== Block::LEAVES){
							continue;
						}
						foreach($vineChecks as $vcIdx => [$vx, $vz, $meta]){
							$px = $tx + $dx + $vx;
							$pz = $tz + $dz + $vz;
							if(!$out->contains($px, $pz)){
								continue;
							}
							$vh = abs(($px * 31) ^ ($pz * 17) ^ ($yy * 13) ^ ($vcIdx * 7) ^ $vineSeed);
							if(($vh % 5) !== 0){
								continue;
							}
							$len = 2 + ($vh % 3);
							for($k = 0; $k < $len; ++$k){
								if($yy - $k <= $ty + 1){
									break;
								}
								if($out->getBlockIdAt($px, $yy - $k, $pz) !== Block::AIR){
									break;
								}
								$this->setBlock($out, $px, $yy - $k, $pz, Block::VINE, $meta);
							}
						}
					}
				}
			}
		}
	}

	private function tryGiantMushroom(ClippedChunkManager $out, int $baseX, int $baseZ, Random $random) : void{
		$cx = $baseX + $random->nextRange(4, 11);
		$cz = $baseZ + $random->nextRange(4, 11);
		if($this->getColumnBiome($cx, $cz) !== Biome::SWAMP){
			return;
		}
		$cy = $this->getSurfaceY($cx, $cz);
		if($cy < 62 or $cy > 76){
			return;
		}
		$below = $this->level->getBlockIdAt($cx, $cy, $cz);
		if($below !== Block::GRASS and $below !== Block::DIRT){
			return;
		}
		$isRed = $random->nextBoolean();
		$capBlock = $isRed ? Block::RED_MUSHROOM_BLOCK : Block::BROWN_MUSHROOM_BLOCK;
		$h = $random->nextRange(4, 5);
		for($ly = 1; $ly <= $h; ++$ly){
			$this->setBlock($out, $cx, $cy + $ly, $cz, $capBlock, 10); // Stem metadata
		}
		$capY = $cy + $h;
		if($isRed){
			for($dx = -2; $dx <= 2; ++$dx){
				for($dz = -2; $dz <= 2; ++$dz){
					if(abs($dx) === 2 and abs($dz) === 2){
						continue;
					}
					if(abs($dx) === 2 or abs($dz) === 2){
						$this->setBlock($out, $cx + $dx, $capY - 1, $cz + $dz, $capBlock, 14);
						$this->setBlock($out, $cx + $dx, $capY, $cz + $dz, $capBlock, 14);
					}elseif($dx === 0 and $dz === 0){
						$this->setBlock($out, $cx, $capY + 1, $cz, $capBlock, 5);
					}else{
						$this->setBlock($out, $cx + $dx, $capY + 1, $cz + $dz, $capBlock, 14);
					}
				}
			}
		}else{
			for($dx = -2; $dx <= 2; ++$dx){
				for($dz = -2; $dz <= 2; ++$dz){
					if(abs($dx) === 2 and abs($dz) === 2){
						continue;
					}
					$this->setBlock($out, $cx + $dx, $capY, $cz + $dz, $capBlock, 14);
				}
			}
		}
	}

	private function scatterLilyPads(ClippedChunkManager $out, int $baseX, int $baseZ, Random $random, int $count) : void{
		for($i = 0; $i < $count; ++$i){
			$x = $baseX + $random->nextRange(1, 14);
			$z = $baseZ + $random->nextRange(1, 14);
			if($this->getColumnBiome($x, $z) !== Biome::SWAMP){
				continue;
			}
			$idAt62 = $this->level->getBlockIdAt($x, 62, $z);
			if(($idAt62 === Block::STILL_WATER or $idAt62 === Block::WATER) and $this->level->getBlockIdAt($x, 63, $z) === Block::AIR){
				$this->setBlock($out, $x, 63, $z, Block::WATER_LILY, 0);
			}
		}
	}

	private function tryDoublePlantGrove(ClippedChunkManager $out, int $baseX, int $baseZ, Random $random, array $types) : void{
		$cx = $baseX + $random->nextRange(3, 12);
		$cz = $baseZ + $random->nextRange(3, 12);
		$meta = $types[$random->nextBoundedInt(count($types))];
		$count = $random->nextRange(2, 4);

		for($i = 0; $i < $count; ++$i){
			$x = $cx + $random->nextRange(-2, 2);
			$z = $cz + $random->nextRange(-2, 2);
			if(!$out->contains($x, $z)){
				continue;
			}
			$colBiome = $this->getColumnBiome($x, $z);
			if($colBiome !== Biome::FOREST and $colBiome !== Biome::BIRCH_FOREST and $colBiome !== Biome::PLAINS){
				continue;
			}
			$y = $this->getSurfaceY($x, $z);
			if($y <= 62 or $y >= 115){
				continue;
			}
			if($this->level->getBlockIdAt($x, $y, $z) !== Block::GRASS){
				continue;
			}
			if($this->level->getBlockIdAt($x, $y + 1, $z) === Block::AIR and $this->level->getBlockIdAt($x, $y + 2, $z) === Block::AIR){
				$this->setBlock($out, $x, $y + 1, $z, Block::DOUBLE_PLANT, $meta);
				$this->setBlock($out, $x, $y + 2, $z, Block::DOUBLE_PLANT, $meta | DoublePlant::BITFLAG_TOP);
			}
		}
	}

	private function scatterFerns(ClippedChunkManager $out, int $baseX, int $baseZ, Random $random, int $attempts) : void{
		for($i = 0; $i < $attempts; ++$i){
			$x = $baseX + $random->nextRange(0, 15);
			$z = $baseZ + $random->nextRange(0, 15);
			$colBiome = $this->getColumnBiome($x, $z);
			if($colBiome !== Biome::TAIGA and $colBiome !== Biome::SMALL_MOUNTAINS){
				continue;
			}
			$y = $this->getSurfaceY($x, $z);
			if($y <= 62 or $y >= 116){
				continue;
			}
			$below = $this->level->getBlockIdAt($x, $y, $z);
			if(($below === Block::GRASS or $below === Block::PODZOL) and $this->level->getBlockIdAt($x, $y + 1, $z) === Block::AIR){
				if($random->nextBoundedInt(5) === 0 and $this->level->getBlockIdAt($x, $y + 2, $z) === Block::AIR){
					$this->setBlock($out, $x, $y + 1, $z, Block::DOUBLE_PLANT, self::DP_LARGE_FERN);
					$this->setBlock($out, $x, $y + 2, $z, Block::DOUBLE_PLANT, self::DP_LARGE_FERN | DoublePlant::BITFLAG_TOP);
				}else{
					$this->setBlock($out, $x, $y + 1, $z, Block::TALL_GRASS, 2);
				}
			}
		}
	}

	private function scatterMushrooms(ClippedChunkManager $out, int $baseX, int $baseZ, Random $random, int $attempts) : void{
		for($i = 0; $i < $attempts; ++$i){
			if($random->nextBoundedInt(3) !== 0){
				continue;
			}
			$x = $baseX + $random->nextRange(1, 14);
			$z = $baseZ + $random->nextRange(1, 14);
			$colBiome = $this->getColumnBiome($x, $z);
			if($colBiome !== Biome::FOREST and $colBiome !== Biome::BIRCH_FOREST and $colBiome !== Biome::TAIGA and $colBiome !== Biome::SWAMP){
				continue;
			}
			$y = $this->getSurfaceY($x, $z);
			if($y <= 62 or $y >= 104){
				continue;
			}
			$below = $this->level->getBlockIdAt($x, $y, $z);
			if(($below === Block::PODZOL or $below === Block::GRASS) and $this->level->getBlockIdAt($x, $y + 1, $z) === Block::AIR){
				$id = $random->nextBoolean() ? Block::BROWN_MUSHROOM : Block::RED_MUSHROOM;
				$this->setBlock($out, $x, $y + 1, $z, $id, 0);
			}
		}
	}

	private function tryPumpkinPatch(ClippedChunkManager $out, int $baseX, int $baseZ, Random $random) : void{
		$cx = $baseX + $random->nextRange(4, 11);
		$cz = $baseZ + $random->nextRange(4, 11);
		$count = $random->nextRange(2, 4);
		for($i = 0; $i < $count; ++$i){
			$px = $cx + $random->nextRange(-2, 2);
			$pz = $cz + $random->nextRange(-2, 2);
			if(!$out->contains($px, $pz) or $this->getColumnBiome($px, $pz) !== Biome::PLAINS){
				continue;
			}
			$py = $this->getSurfaceY($px, $pz);
			if($py <= 62 or $py >= 92){
				continue;
			}
			if($this->level->getBlockIdAt($px, $py, $pz) === Block::GRASS and $this->level->getBlockIdAt($px, $py + 1, $pz) === Block::AIR){
				$this->setBlock($out, $px, $py + 1, $pz, Block::PUMPKIN, $random->nextBoundedInt(4));
			}
		}
	}

	private function scatterSugarCane(ClippedChunkManager $out, int $baseX, int $baseZ, Random $random, int $attempts) : void{
		for($i = 0; $i < $attempts; ++$i){
			$x = $baseX + $random->nextRange(2, 13);
			$z = $baseZ + $random->nextRange(2, 13);
			$colBiome = $this->getColumnBiome($x, $z);
			if($colBiome === Biome::DESERT or $colBiome === Biome::ICE_PLAINS or $colBiome === Biome::OCEAN){
				continue;
			}
			$y = $this->getSurfaceY($x, $z);
			if($y < 62 or $y > 64){
				continue;
			}
			$below = $this->level->getBlockIdAt($x, $y, $z);
			if($below !== Block::SAND and $below !== Block::GRASS){
				continue;
			}
			$nearWater =
				$this->level->getBlockIdAt($x + 1, $y, $z) === Block::STILL_WATER or
				$this->level->getBlockIdAt($x - 1, $y, $z) === Block::STILL_WATER or
				$this->level->getBlockIdAt($x, $y, $z + 1) === Block::STILL_WATER or
				$this->level->getBlockIdAt($x, $y, $z - 1) === Block::STILL_WATER;
			if(!$nearWater){
				continue;
			}
			$height = $random->nextRange(2, 3);
			for($h = 1; $h <= $height; ++$h){
				if($this->level->getBlockIdAt($x, $y + $h, $z) === Block::AIR){
					$this->setBlock($out, $x, $y + $h, $z, Block::SUGARCANE_BLOCK, 0);
				}else{
					break;
				}
			}
		}
	}

	private function scatterDesertDetails(ClippedChunkManager $out, int $baseX, int $baseZ, Random $random) : void{
		for($i = 0; $i < 4; ++$i){
			$x = $baseX + $random->nextRange(2, 13);
			$z = $baseZ + $random->nextRange(2, 13);
			if($this->getColumnBiome($x, $z) !== Biome::DESERT){
				continue;
			}
			$y = $this->getSurfaceY($x, $z);
			if($y <= 62 or $y >= 110){
				continue;
			}
			if($this->level->getBlockIdAt($x, $y, $z) !== Block::SAND or $this->level->getBlockIdAt($x, $y + 1, $z) !== Block::AIR){
				continue;
			}

			if($i < 2 and $random->nextBoundedInt(2) === 0){
				$this->setBlock($out, $x, $y + 1, $z, Block::DEAD_BUSH, 0);
			}elseif($i >= 2 and $random->nextBoundedInt(4) === 0){
				if(
					!BlockFactory::$solid[$this->level->getBlockIdAt($x + 1, $y + 1, $z)] and
					!BlockFactory::$solid[$this->level->getBlockIdAt($x - 1, $y + 1, $z)] and
					!BlockFactory::$solid[$this->level->getBlockIdAt($x, $y + 1, $z + 1)] and
					!BlockFactory::$solid[$this->level->getBlockIdAt($x, $y + 1, $z - 1)]
				){
					$h = $random->nextRange(2, 3);
					for($k = 1; $k <= $h; ++$k){
						if($this->level->getBlockIdAt($x, $y + $k, $z) === Block::AIR){
							$this->setBlock($out, $x, $y + $k, $z, Block::CACTUS, 0);
						}else{
							break;
						}
					}
				}
			}
		}
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
