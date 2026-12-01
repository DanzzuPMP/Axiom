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
use pocketmine\block\Wood;
use pocketmine\level\biome\Biome;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\object\BigTree;
use pocketmine\utils\Random;
use function abs;
use function count;
use function max;
use function min;

/**
 * Vanilla+ biome accents inspired by Geophilic & Blooming Biosphere using classic 0.15.10-safe blocks.
 */
class VanillaDetailPopulator extends Populator{

	public function populate(ChunkManager $level, int $chunkX, int $chunkZ, Random $random){
		$chunk = $level->getChunk($chunkX, $chunkZ);
		if($chunk === null){
			return;
		}
		$biomeId = $chunk->getBiomeId(8, 8);
		$baseX = $chunkX << 4;
		$baseZ = $chunkZ << 4;

		// 1. Shoreline Sugar Cane across non-frozen biomes
		if($biomeId !== Biome::ICE_PLAINS && $biomeId !== Biome::TAIGA){
			$this->placeSugarCane($level, $baseX, $baseZ, $random);
		}

		// 2. Biome-specific Geophilic / Biosphere flora & geological accents
		switch($biomeId){
			case Biome::FOREST:
			case Biome::BIRCH_FOREST:
				$isBirch = ($biomeId === Biome::BIRCH_FOREST);
				$woodType = $isBirch ? Wood::BIRCH : Wood::OAK;
				if($biomeId === Biome::FOREST && $random->nextBoundedInt(5) === 0){
					$this->tryBigTree($level, $baseX, $baseZ, $random);
				}
				if($random->nextBoundedInt(4) === 0){
					$this->placeFallenLog($level, $baseX, $baseZ, $random, $woodType);
				}
				if($random->nextBoundedInt(3) === 0){
					$this->placeBush($level, $baseX, $baseZ, $random, $woodType);
				}
				if($random->nextBoundedInt(4) === 0){
					$this->placeBoulder($level, $baseX, $baseZ, $random, true);
				}
				$this->placeDoublePlants($level, $baseX, $baseZ, $random, [1, 2, 4, 5], 2);
				$this->placeFernsAndMushrooms($level, $baseX, $baseZ, $random, 2, 2);
				break;

			case Biome::TAIGA:
				if($random->nextBoundedInt(4) === 0){
					$this->placeFallenLog($level, $baseX, $baseZ, $random, Wood::SPRUCE);
				}
				if($random->nextBoundedInt(3) === 0){
					$this->placeBush($level, $baseX, $baseZ, $random, Wood::SPRUCE);
				}
				if($random->nextBoundedInt(3) === 0){
					$this->placeBoulder($level, $baseX, $baseZ, $random, true);
				}
				$this->placeDoublePlants($level, $baseX, $baseZ, $random, [3], 2);
				$this->placeFernsAndMushrooms($level, $baseX, $baseZ, $random, 5, 2);
				if($random->nextBoundedInt(28) === 0){
					$this->placePumpkinPatch($level, $baseX, $baseZ, $random);
				}
				break;

			case Biome::PLAINS:
				if($random->nextBoundedInt(14) === 0){
					$this->tryBigTree($level, $baseX, $baseZ, $random);
				}
				if($random->nextBoundedInt(5) === 0){
					$this->placeBush($level, $baseX, $baseZ, $random, Wood::OAK);
				}
				$this->placeDoublePlants($level, $baseX, $baseZ, $random, [0, 2], 3);
				if($random->nextBoundedInt(24) === 0){
					$this->placePumpkinPatch($level, $baseX, $baseZ, $random);
				}
				break;

			case Biome::SWAMP:
				$this->placeSwampAccents($level, $baseX, $baseZ, $random);
				$this->placeFernsAndMushrooms($level, $baseX, $baseZ, $random, 1, 3);
				break;

			case Biome::DESERT:
				$this->placeDesertAccents($level, $baseX, $baseZ, $random);
				break;

			case Biome::MOUNTAINS:
			case Biome::SMALL_MOUNTAINS:
				if($random->nextBoundedInt(3) === 0){
					$this->placeBoulder($level, $baseX, $baseZ, $random, false);
				}
				$this->placeFernsAndMushrooms($level, $baseX, $baseZ, $random, 2, 0);
				break;
		}
	}

	private function tryBigTree(ChunkManager $level, int $baseX, int $baseZ, Random $random) : void{
		$x = $baseX + $random->nextRange(3, 12);
		$z = $baseZ + $random->nextRange(3, 12);
		$y = $this->surfaceAirY($level, $x, $z);
		if($y <= 63 || !$this->isSoil($level->getBlockIdAt($x, $y - 1, $z))){
			return;
		}
		$tree = new BigTree();
		if($tree->canPlaceObject($level, $x, $y, $z, $random)){
			$tree->placeObject($level, $x, $y, $z, $random);
		}
	}

	private function placeFallenLog(ChunkManager $level, int $baseX, int $baseZ, Random $random, int $woodType) : void{
		$dirX = $random->nextBoolean();
		$len = $random->nextRange(3, 4);
		$x = $baseX + $random->nextRange(2, 10);
		$z = $baseZ + $random->nextRange(2, 10);
		$y = $this->surfaceAirY($level, $x, $z);
		if($y <= 63 || !$this->isSoil($level->getBlockIdAt($x, $y - 1, $z))){
			return;
		}

		// Optional upright 1-block stump one space behind the fallen log
		$sx = $x - ($dirX ? 2 : 0);
		$sz = $z - ($dirX ? 0 : 2);
		$sy = $this->surfaceAirY($level, $sx, $sz);
		if($sy === $y && $this->isSoil($level->getBlockIdAt($sx, $sy - 1, $sz)) && $level->getBlockIdAt($sx, $sy, $sz) === Block::AIR){
			$level->setBlockIdAt($sx, $sy, $sz, Block::LOG);
			$level->setBlockDataAt($sx, $sy, $sz, $woodType);
		}

		$axisMeta = $woodType | ($dirX ? 0x04 : 0x08);
		for($i = 0; $i < $len; ++$i){
			$lx = $x + ($dirX ? $i : 0);
			$lz = $z + ($dirX ? 0 : $i);
			$ly = $this->surfaceAirY($level, $lx, $lz);
			if($ly !== $y || !$this->isSoil($level->getBlockIdAt($lx, $ly - 1, $lz))){
				break;
			}
			$cur = $level->getBlockIdAt($lx, $ly, $lz);
			if($cur !== Block::AIR && $cur !== Block::TALL_GRASS && $cur !== Block::SNOW_LAYER){
				break;
			}
			$level->setBlockIdAt($lx, $ly, $lz, Block::LOG);
			$level->setBlockDataAt($lx, $ly, $lz, $axisMeta);
			if($random->nextBoundedInt(5) === 0 && $level->getBlockIdAt($lx, $ly + 1, $lz) === Block::AIR){
				$level->setBlockIdAt($lx, $ly + 1, $lz, $random->nextBoolean() ? Block::BROWN_MUSHROOM : Block::RED_MUSHROOM);
				$level->setBlockDataAt($lx, $ly + 1, $lz, 0);
			}
		}
	}

	private function placeBush(ChunkManager $level, int $baseX, int $baseZ, Random $random, int $woodType) : void{
		$x = $baseX + $random->nextRange(2, 13);
		$z = $baseZ + $random->nextRange(2, 13);
		$y = $this->surfaceAirY($level, $x, $z);
		if($y <= 63 || !$this->isSoil($level->getBlockIdAt($x, $y - 1, $z))){
			return;
		}
		if($level->getBlockIdAt($x, $y, $z) !== Block::AIR){
			return;
		}
		$level->setBlockIdAt($x, $y, $z, Block::LOG);
		$level->setBlockDataAt($x, $y, $z, $woodType);

		foreach([[0, 1, 0], [1, 0, 0], [-1, 0, 0], [0, 0, 1], [0, 0, -1], [1, 1, 0], [-1, 1, 0], [0, 1, 1], [0, 1, -1]] as [$ox, $oy, $oz]){
			if($oy === 1 && $ox !== 0 && $oz !== 0){
				continue;
			}
			if($oy === 1 && ($ox !== 0 || $oz !== 0) && $random->nextBoundedInt(2) === 0){
				continue;
			}
			$lx = $x + $ox;
			$ly = $y + $oy;
			$lz = $z + $oz;
			if(!BlockFactory::$solid[$level->getBlockIdAt($lx, $ly, $lz)]){
				$level->setBlockIdAt($lx, $ly, $lz, Block::LEAVES);
				$level->setBlockDataAt($lx, $ly, $lz, $woodType);
			}
		}
	}

	private function placeBoulder(ChunkManager $level, int $baseX, int $baseZ, Random $random, bool $mossy) : void{
		$x = $baseX + $random->nextRange(2, 13);
		$z = $baseZ + $random->nextRange(2, 13);
		$y = $this->surfaceAirY($level, $x, $z);
		if($y <= 63 || $y >= 118){
			return;
		}
		$ground = $level->getBlockIdAt($x, $y - 1, $z);
		if(!$this->isSoil($ground) && $ground !== Block::STONE && $ground !== Block::GRAVEL){
			return;
		}
		for($ox = -1; $ox <= 1; ++$ox){
			for($oz = -1; $oz <= 1; ++$oz){
				if(abs($ox) + abs($oz) > 1 && $random->nextBoundedInt(3) !== 0){
					continue;
				}
				$by = $this->surfaceAirY($level, $x + $ox, $z + $oz);
				if($by <= 0 || abs($by - $y) > 1){
					continue;
				}
				$id = $mossy ? ($random->nextBoundedInt(3) === 0 ? Block::COBBLESTONE : Block::MOSSY_COBBLESTONE) : Block::COBBLESTONE;
				$level->setBlockIdAt($x + $ox, $by, $z + $oz, $id);
				$level->setBlockDataAt($x + $ox, $by, $z + $oz, 0);
				if($ox === 0 && $oz === 0 && $random->nextBoolean()){
					$level->setBlockIdAt($x, $by + 1, $z, $mossy ? Block::MOSSY_COBBLESTONE : Block::STONE);
					$level->setBlockDataAt($x, $by + 1, $z, 0);
				}
			}
		}
	}

	/**
	 * @param int[] $variants
	 */
	private function placeDoublePlants(ChunkManager $level, int $baseX, int $baseZ, Random $random, array $variants, int $tries) : void{
		$maxIdx = count($variants) - 1;
		for($i = 0; $i < $tries; ++$i){
			$x = $baseX + $random->nextRange(0, 15);
			$z = $baseZ + $random->nextRange(0, 15);
			$y = $this->surfaceAirY($level, $x, $z);
			if($y <= 62 || $y >= $level->getWorldHeight() - 3){
				continue;
			}
			$below = $level->getBlockIdAt($x, $y - 1, $z);
			if(($below === Block::GRASS || $below === Block::PODZOL)
				&& $level->getBlockIdAt($x, $y, $z) === Block::AIR
				&& $level->getBlockIdAt($x, $y + 1, $z) === Block::AIR){
				$variant = $variants[$random->nextRange(0, $maxIdx)];
				$level->setBlockIdAt($x, $y, $z, Block::DOUBLE_PLANT);
				$level->setBlockDataAt($x, $y, $z, $variant);
				$level->setBlockIdAt($x, $y + 1, $z, Block::DOUBLE_PLANT);
				$level->setBlockDataAt($x, $y + 1, $z, $variant | DoublePlant::BITFLAG_TOP);
			}
		}
	}

	private function placeFernsAndMushrooms(ChunkManager $level, int $baseX, int $baseZ, Random $random, int $fernTries, int $mushTries) : void{
		for($i = 0; $i < $fernTries; ++$i){
			$x = $baseX + $random->nextRange(0, 15);
			$z = $baseZ + $random->nextRange(0, 15);
			$y = $this->surfaceAirY($level, $x, $z);
			if($y <= 62){
				continue;
			}
			$cur = $level->getBlockIdAt($x, $y, $z);
			if(($cur === Block::AIR || $cur === Block::SNOW_LAYER) && $this->isSoil($level->getBlockIdAt($x, $y - 1, $z))){
				$level->setBlockIdAt($x, $y, $z, Block::TALL_GRASS);
				$level->setBlockDataAt($x, $y, $z, 2); // Fern
			}
		}
		for($i = 0; $i < $mushTries; ++$i){
			if($random->nextBoundedInt(2) !== 0){
				continue;
			}
			$x = $baseX + $random->nextRange(0, 15);
			$z = $baseZ + $random->nextRange(0, 15);
			$y = $this->surfaceAirY($level, $x, $z);
			if($y <= 62){
				continue;
			}
			if($level->getBlockIdAt($x, $y, $z) === Block::AIR && $this->isSoil($level->getBlockIdAt($x, $y - 1, $z))){
				$level->setBlockIdAt($x, $y, $z, $random->nextBoolean() ? Block::BROWN_MUSHROOM : Block::RED_MUSHROOM);
				$level->setBlockDataAt($x, $y, $z, 0);
			}
		}
	}

	private function placeSugarCane(ChunkManager $level, int $baseX, int $baseZ, Random $random) : void{
		for($i = 0; $i < 4; ++$i){
			$x = $baseX + $random->nextRange(1, 14);
			$z = $baseZ + $random->nextRange(1, 14);
			$below = $level->getBlockIdAt($x, 62, $z);
			if(($below !== Block::SAND && $below !== Block::GRASS && $below !== Block::DIRT) || $level->getBlockIdAt($x, 63, $z) !== Block::AIR){
				continue;
			}
			$nearWater =
				$level->getBlockIdAt($x + 1, 62, $z) === Block::STILL_WATER ||
				$level->getBlockIdAt($x - 1, 62, $z) === Block::STILL_WATER ||
				$level->getBlockIdAt($x, 62, $z + 1) === Block::STILL_WATER ||
				$level->getBlockIdAt($x, 62, $z - 1) === Block::STILL_WATER;
			if(!$nearWater){
				continue;
			}
			$h = $random->nextRange(2, 3);
			for($yy = 0; $yy < $h; ++$yy){
				if($level->getBlockIdAt($x, 63 + $yy, $z) !== Block::AIR){
					break;
				}
				$level->setBlockIdAt($x, 63 + $yy, $z, Block::SUGARCANE_BLOCK);
				$level->setBlockDataAt($x, 63 + $yy, $z, 0);
			}
		}
	}

	private function placeSwampAccents(ChunkManager $level, int $baseX, int $baseZ, Random $random) : void{
		// Water lily pads on swamp pools
		for($i = 0; $i < 6; ++$i){
			$x = $baseX + $random->nextRange(0, 15);
			$z = $baseZ + $random->nextRange(0, 15);
			if($level->getBlockIdAt($x, 62, $z) === Block::STILL_WATER && $level->getBlockIdAt($x, 63, $z) === Block::AIR){
				$level->setBlockIdAt($x, 63, $z, Block::WATER_LILY);
				$level->setBlockDataAt($x, 63, $z, 0);
			}
		}
		// Scattered swamp oak trees + blue orchids
		if($random->nextBoundedInt(2) === 0){
			$x = $baseX + $random->nextRange(3, 12);
			$z = $baseZ + $random->nextRange(3, 12);
			$y = $this->surfaceAirY($level, $x, $z);
			if($y >= 63 && $y <= 67 && $this->isSoil($level->getBlockIdAt($x, $y - 1, $z))){
				\pocketmine\level\generator\object\Tree::growTree($level, $x, $y, $z, $random, 0);
			}
		}
	}

	private function placeDesertAccents(ChunkManager $level, int $baseX, int $baseZ, Random $random) : void{
		// Cacti (with full 4-neighbor air clearance)
		for($i = 0; $i < 2; ++$i){
			$x = $baseX + $random->nextRange(1, 14);
			$z = $baseZ + $random->nextRange(1, 14);
			$y = $this->surfaceAirY($level, $x, $z);
			if($y <= 63 || $level->getBlockIdAt($x, $y - 1, $z) !== Block::SAND || $level->getBlockIdAt($x, $y, $z) !== Block::AIR){
				continue;
			}
			$clear =
				$level->getBlockIdAt($x + 1, $y, $z) === Block::AIR &&
				$level->getBlockIdAt($x - 1, $y, $z) === Block::AIR &&
				$level->getBlockIdAt($x, $y, $z + 1) === Block::AIR &&
				$level->getBlockIdAt($x, $y, $z - 1) === Block::AIR;
			if(!$clear){
				continue;
			}
			$h = $random->nextRange(1, 3);
			for($yy = 0; $yy < $h; ++$yy){
				$level->setBlockIdAt($x, $y + $yy, $z, Block::CACTUS);
				$level->setBlockDataAt($x, $y + $yy, $z, 0);
			}
		}
		// Dead bushes
		for($i = 0; $i < 2; ++$i){
			$x = $baseX + $random->nextRange(0, 15);
			$z = $baseZ + $random->nextRange(0, 15);
			$y = $this->surfaceAirY($level, $x, $z);
			if($y > 63 && $level->getBlockIdAt($x, $y - 1, $z) === Block::SAND && $level->getBlockIdAt($x, $y, $z) === Block::AIR){
				$level->setBlockIdAt($x, $y, $z, Block::DEAD_BUSH);
				$level->setBlockDataAt($x, $y, $z, 0);
			}
		}
	}

	private function placePumpkinPatch(ChunkManager $level, int $baseX, int $baseZ, Random $random) : void{
		$cx = $baseX + $random->nextRange(3, 12);
		$cz = $baseZ + $random->nextRange(3, 12);
		for($i = 0; $i < 5; ++$i){
			$x = $cx + $random->nextRange(-2, 2);
			$z = $cz + $random->nextRange(-2, 2);
			$y = $this->surfaceAirY($level, $x, $z);
			if($y > 63 && $this->isSoil($level->getBlockIdAt($x, $y - 1, $z)) && $level->getBlockIdAt($x, $y, $z) === Block::AIR){
				$level->setBlockIdAt($x, $y, $z, Block::PUMPKIN);
				$level->setBlockDataAt($x, $y, $z, $random->nextRange(0, 3));
			}
		}
	}

	private function surfaceAirY(ChunkManager $level, int $x, int $z) : int{
		$chunk = $level->getChunk($x >> 4, $z >> 4);
		if($chunk === null){
			return -1;
		}
		$maxY = $level->getWorldHeight() - 1;
		$start = min($maxY, max(64, $chunk->getHighestBlockAt($x & 0x0f, $z & 0x0f) + 2));
		for($y = $start; $y > 0; --$y){
			$b = $chunk->getBlockId($x & 0x0f, $y, $z & 0x0f);
			if($b !== Block::AIR && $b !== Block::LEAVES && $b !== Block::LEAVES2 && $b !== Block::SNOW_LAYER){
				return $y + 1;
			}
		}
		return -1;
	}

	private function isSoil(int $id) : bool{
		return $id === Block::GRASS || $id === Block::DIRT || $id === Block::PODZOL;
	}
}
