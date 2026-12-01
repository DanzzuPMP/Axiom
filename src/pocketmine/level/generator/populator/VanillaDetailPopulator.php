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
use pocketmine\level\generator\object\OakTree;
use pocketmine\level\generator\object\SpruceTree;
use pocketmine\utils\Random;
use function abs;
use function min;

/**
 * Adds grounded, natural vanilla micro-details (fallen logs, fieldstones, swamp trees,
 * meadow clusters, sugar cane, ferns, lily pads, cacti) kept safely under Y=127.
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

	private function setBlock(int $x, int $y, int $z, int $id, int $data = 0) : void{
		$this->level->setBlockIdAt($x, $y, $z, $id);
		if($data !== 0){
			$this->level->setBlockDataAt($x, $y, $z, $data);
		}
	}

	public function populate(ChunkManager $level, int $chunkX, int $chunkZ, Random $random) : void{
		$this->level = $level;
		$chunk = $level->getChunk($chunkX, $chunkZ);
		if($chunk === null){
			return;
		}

		$baseX = $chunkX << 4;
		$baseZ = $chunkZ << 4;
		$biomeId = $chunk->getBiomeId(7, 7);

		switch($biomeId){
			case Biome::FOREST:
			case Biome::BIRCH_FOREST:
				if($random->nextBoundedInt(7) === 0){
					$this->tryPlaceBigOak($baseX, $baseZ, $random);
				}
				if($random->nextBoundedInt(6) === 0){
					$this->tryFallenLog($baseX, $baseZ, $random, $biomeId === Biome::BIRCH_FOREST ? Wood::BIRCH : Wood::OAK);
				}
				if($random->nextBoundedInt(3) === 0){
					$this->tryUndergrowthShrub($baseX, $baseZ, $random, $biomeId === Biome::BIRCH_FOREST ? Wood::BIRCH : Wood::OAK);
				}
				if($random->nextBoundedInt(4) === 0){
					$this->tryDoublePlantGrove($baseX, $baseZ, $random, [self::DP_LILAC, self::DP_ROSE_BUSH, self::DP_PEONY]);
				}
				$this->scatterMushrooms($baseX, $baseZ, $random, 2);
				break;

			case Biome::PLAINS:
				if($random->nextBoundedInt(14) === 0){
					$this->tryPlaceBigOak($baseX, $baseZ, $random);
				}
				if($random->nextBoundedInt(5) === 0){
					$this->tryDoublePlantGrove($baseX, $baseZ, $random, [self::DP_SUNFLOWER, self::DP_TALL_GRASS]);
				}
				if($random->nextBoundedInt(18) === 0){
					$this->tryPumpkinPatch($baseX, $baseZ, $random);
				}
				break;

			case Biome::TAIGA:
				if($random->nextBoundedInt(7) === 0){
					$this->tryMossyOutcrop($baseX, $baseZ, $random);
				}
				if($random->nextBoundedInt(6) === 0){
					$this->tryFallenLog($baseX, $baseZ, $random, Wood::SPRUCE);
				}
				$this->scatterFerns($baseX, $baseZ, $random, 6);
				$this->scatterMushrooms($baseX, $baseZ, $random, 2);
				break;

			case Biome::SWAMP:
				$this->placeSwampTreesAndVines($baseX, $baseZ, $random);
				$this->scatterLilyPads($baseX, $baseZ, $random, 5);
				$this->scatterMushrooms($baseX, $baseZ, $random, 2);
				break;

			case Biome::SMALL_MOUNTAINS:
				if($random->nextBoundedInt(3) === 0){
					$this->tryAlpineSpruce($baseX, $baseZ, $random);
				}
				if($random->nextBoundedInt(9) === 0){
					$this->tryMossyOutcrop($baseX, $baseZ, $random);
				}
				$this->scatterFerns($baseX, $baseZ, $random, 3);
				break;

			case Biome::MOUNTAINS:
				if($random->nextBoundedInt(4) === 0){
					$this->tryAlpineSpruce($baseX, $baseZ, $random);
				}
				if($random->nextBoundedInt(10) === 0){
					$this->tryMossyOutcrop($baseX, $baseZ, $random);
				}
				break;

			case Biome::DESERT:
				$this->scatterDesertDetails($baseX, $baseZ, $random);
				break;
		}

		// Coastal and riverbank reeds across mild biomes
		if($biomeId !== Biome::DESERT and $biomeId !== Biome::ICE_PLAINS and $biomeId !== Biome::OCEAN){
			$this->scatterSugarCane($baseX, $baseZ, $random, $biomeId === Biome::SWAMP ? 5 : 2);
		}
	}

	private function getSurfaceY(int $x, int $z) : int{
		$chunk = $this->level->getChunk($x >> 4, $z >> 4);
		if($chunk === null){
			return -1;
		}
		$maxY = min(124, $this->level->getWorldHeight() - 2);
		$start = min($maxY, $chunk->getHighestBlockAt($x & 0x0f, $z & 0x0f) + 1);
		for($y = $start; $y >= 40; --$y){
			$id = $this->level->getBlockIdAt($x, $y, $z);
			if($id !== Block::AIR and $id !== Block::LEAVES and $id !== Block::LEAVES2 and $id !== Block::SNOW_LAYER and $id !== Block::TALL_GRASS and $id !== Block::VINE){
				return $y;
			}
		}
		return -1;
	}

	private function tryPlaceBigOak(int $baseX, int $baseZ, Random $random) : void{
		$x = $baseX + $random->nextRange(5, 10);
		$z = $baseZ + $random->nextRange(5, 10);
		$y = $this->getSurfaceY($x, $z);
		if($y <= 62 or $y >= 108){
			return;
		}
		$ground = $this->level->getBlockIdAt($x, $y, $z);
		if($ground === Block::GRASS or $ground === Block::DIRT or $ground === Block::PODZOL){
			$tree = new BigTree();
			if($tree->canPlaceObject($this->level, $x, $y + 1, $z, $random)){
				$tree->placeObject($this->level, $x, $y + 1, $z, $random);
			}
		}
	}

	private function tryAlpineSpruce(int $baseX, int $baseZ, Random $random) : void{
		$x = $baseX + $random->nextRange(3, 12);
		$z = $baseZ + $random->nextRange(3, 12);
		$y = $this->getSurfaceY($x, $z);
		if($y <= 63 or $y >= 99){
			return;
		}
		$ground = $this->level->getBlockIdAt($x, $y, $z);
		if($ground === Block::GRASS or $ground === Block::DIRT or $ground === Block::PODZOL){
			$tree = new SpruceTree();
			if($tree->canPlaceObject($this->level, $x, $y + 1, $z, $random)){
				$tree->placeObject($this->level, $x, $y + 1, $z, $random);
			}
		}
	}

	private function tryFallenLog(int $baseX, int $baseZ, Random $random, int $woodType) : void{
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

		// Require level, contiguous grassy/podzol ground under every segment so logs never float or pierce walls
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
			$this->setBlock($px, $baseY + 1, $pz, Block::LOG, $logMeta);
			if($random->nextBoundedInt(4) === 0 and $this->level->getBlockIdAt($px, $baseY + 2, $pz) === Block::AIR){
				$this->setBlock($px, $baseY + 2, $pz, $random->nextBoolean() ? Block::BROWN_MUSHROOM : Block::RED_MUSHROOM, 0);
			}
		}

		// Optional grounded stump separated by 1 gap behind the fallen trunk
		if($random->nextBoundedInt(3) === 0){
			$stumpX = $sx - $dx * 2;
			$stumpZ = $sz - $dz * 2;
			if($this->getSurfaceY($stumpX, $stumpZ) === $baseY and $this->level->getBlockIdAt($stumpX, $baseY + 1, $stumpZ) === Block::AIR){
				$this->setBlock($stumpX, $baseY + 1, $stumpZ, Block::LOG, $woodType);
			}
		}
	}

	private function tryMossyOutcrop(int $baseX, int $baseZ, Random $random) : void{
		$cx = $baseX + $random->nextRange(4, 11);
		$cz = $baseZ + $random->nextRange(4, 11);
		$cy = $this->getSurfaceY($cx, $cz);
		if($cy <= 62 or $cy >= 106){
			return;
		}
		$g = $this->level->getBlockIdAt($cx, $cy, $cz);
		if($g !== Block::GRASS and $g !== Block::PODZOL and $g !== Block::DIRT){
			return;
		}

		// Sunken organic 2.5D rounded fieldstone mound (no artificial cross boxes)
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
				// Embed rock 1 block deep into dirt/grass
				$rockId = $random->nextBoundedInt(3) === 0 ? Block::MOSSY_COBBLESTONE : Block::STONE;
				$rockData = $rockId === Block::STONE && $random->nextBoolean() ? 5 : 0; // Stone or Andesite
				$this->setBlock($px, $gy, $pz, $rockId, $rockData);
				if(($dx === 0 and $dz === 0) or ($random->nextBoundedInt(3) === 0 and $this->level->getBlockIdAt($px, $gy + 1, $pz) === Block::AIR)){
					$this->setBlock($px, $gy + 1, $pz, $rockId, $rockData);
				}
			}
		}
	}

	private function tryUndergrowthShrub(int $baseX, int $baseZ, Random $random, int $woodType) : void{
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

		$this->setBlock($cx, $cy + 1, $cz, Block::LOG, $woodType);
		if($this->level->getBlockIdAt($cx, $cy + 2, $cz) === Block::AIR){
			$this->setBlock($cx, $cy + 2, $cz, Block::LEAVES, $woodType);
		}
		$offsets = [[1, 0], [-1, 0], [0, 1], [0, -1]];
		foreach($offsets as [$ox, $oz]){
			if($random->nextBoundedInt(3) === 0){
				continue;
			}
			$lx = $cx + $ox;
			$lz = $cz + $oz;
			if($this->getSurfaceY($lx, $lz) === $cy and $this->level->getBlockIdAt($lx, $cy + 1, $lz) === Block::AIR){
				$this->setBlock($lx, $cy + 1, $lz, Block::LEAVES, $woodType);
			}
		}
	}

	private function placeSwampTreesAndVines(int $baseX, int $baseZ, Random $random) : void{
		$attempts = 1 + $random->nextBoundedInt(2);
		for($i = 0; $i < $attempts; ++$i){
			$tx = $baseX + $random->nextRange(3, 12);
			$tz = $baseZ + $random->nextRange(3, 12);
			$ty = $this->getSurfaceY($tx, $tz);
			if($ty < 62 or $ty >= 82){
				continue;
			}
			$below = $this->level->getBlockIdAt($tx, $ty, $tz);
			if($below !== Block::GRASS and $below !== Block::DIRT){
				continue;
			}
			$oak = new OakTree();
			if(!$oak->canPlaceObject($this->level, $tx, $ty + 1, $tz, $random)){
				continue;
			}
			$oak->placeObject($this->level, $tx, $ty + 1, $tz, $random);

			// Drape delicate hanging vines around lower outer canopy edge (S=1, W=2, N=4, E=8)
			$vineChecks = [
				[-1, 0, 2], [1, 0, 8], [0, -1, 4], [0, 1, 1]
			];
			for($yy = $ty + 4; $yy <= $ty + 6; ++$yy){
				for($dx = -2; $dx <= 2; ++$dx){
					for($dz = -2; $dz <= 2; ++$dz){
						if($this->level->getBlockIdAt($tx + $dx, $yy, $tz + $dz) !== Block::LEAVES){
							continue;
						}
						foreach($vineChecks as [$vx, $vz, $meta]){
							if($random->nextBoundedInt(5) !== 0){
								continue;
							}
							$px = $tx + $dx + $vx;
							$pz = $tz + $dz + $vz;
							$len = $random->nextRange(2, 4);
							for($k = 0; $k < $len; ++$k){
								if($yy - $k <= $ty + 1){
									break;
								}
								if($this->level->getBlockIdAt($px, $yy - $k, $pz) !== Block::AIR){
									break;
								}
								$this->setBlock($px, $yy - $k, $pz, Block::VINE, $meta);
							}
						}
					}
				}
			}
		}
	}

	private function scatterLilyPads(int $baseX, int $baseZ, Random $random, int $count) : void{
		for($i = 0; $i < $count; ++$i){
			$x = $baseX + $random->nextRange(1, 14);
			$z = $baseZ + $random->nextRange(1, 14);
			$idAt62 = $this->level->getBlockIdAt($x, 62, $z);
			if(($idAt62 === Block::STILL_WATER or $idAt62 === Block::WATER) and $this->level->getBlockIdAt($x, 63, $z) === Block::AIR){
				$this->setBlock($x, 63, $z, Block::WATER_LILY, 0);
			}
		}
	}

	private function tryDoublePlantGrove(int $baseX, int $baseZ, Random $random, array $types) : void{
		$cx = $baseX + $random->nextRange(3, 12);
		$cz = $baseZ + $random->nextRange(3, 12);
		$meta = $types[$random->nextBoundedInt(count($types))];
		$count = $random->nextRange(2, 4);

		for($i = 0; $i < $count; ++$i){
			$x = $cx + $random->nextRange(-2, 2);
			$z = $cz + $random->nextRange(-2, 2);
			$y = $this->getSurfaceY($x, $z);
			if($y <= 62 or $y >= 115){
				continue;
			}
			if($this->level->getBlockIdAt($x, $y, $z) !== Block::GRASS){
				continue;
			}
			if($this->level->getBlockIdAt($x, $y + 1, $z) === Block::AIR and $this->level->getBlockIdAt($x, $y + 2, $z) === Block::AIR){
				$this->setBlock($x, $y + 1, $z, Block::DOUBLE_PLANT, $meta);
				$this->setBlock($x, $y + 2, $z, Block::DOUBLE_PLANT, $meta | 8);
			}
		}
	}

	private function scatterFerns(int $baseX, int $baseZ, Random $random, int $attempts) : void{
		for($i = 0; $i < $attempts; ++$i){
			$x = $baseX + $random->nextRange(0, 15);
			$z = $baseZ + $random->nextRange(0, 15);
			$y = $this->getSurfaceY($x, $z);
			if($y <= 62 or $y >= 116){
				continue;
			}
			$below = $this->level->getBlockIdAt($x, $y, $z);
			if(($below === Block::GRASS or $below === Block::PODZOL) and $this->level->getBlockIdAt($x, $y + 1, $z) === Block::AIR){
				if($random->nextBoundedInt(5) === 0 and $this->level->getBlockIdAt($x, $y + 2, $z) === Block::AIR){
					$this->setBlock($x, $y + 1, $z, Block::DOUBLE_PLANT, self::DP_LARGE_FERN);
					$this->setBlock($x, $y + 2, $z, Block::DOUBLE_PLANT, self::DP_LARGE_FERN | DoublePlant::BITFLAG_TOP);
				}else{
					$this->setBlock($x, $y + 1, $z, Block::TALL_GRASS, 2);
				}
			}
		}
	}

	private function scatterMushrooms(int $baseX, int $baseZ, Random $random, int $attempts) : void{
		for($i = 0; $i < $attempts; ++$i){
			if($random->nextBoundedInt(3) !== 0){
				continue;
			}
			$x = $baseX + $random->nextRange(1, 14);
			$z = $baseZ + $random->nextRange(1, 14);
			$y = $this->getSurfaceY($x, $z);
			if($y <= 62 or $y >= 104){
				continue;
			}
			$below = $this->level->getBlockIdAt($x, $y, $z);
			if(($below === Block::PODZOL or $below === Block::GRASS) and $this->level->getBlockIdAt($x, $y + 1, $z) === Block::AIR){
				$id = $random->nextBoolean() ? Block::BROWN_MUSHROOM : Block::RED_MUSHROOM;
				$this->setBlock($x, $y + 1, $z, $id, 0);
			}
		}
	}

	private function tryPumpkinPatch(int $baseX, int $baseZ, Random $random) : void{
		$cx = $baseX + $random->nextRange(4, 11);
		$cz = $baseZ + $random->nextRange(4, 11);
		$count = $random->nextRange(2, 4);
		for($i = 0; $i < $count; ++$i){
			$px = $cx + $random->nextRange(-2, 2);
			$pz = $cz + $random->nextRange(-2, 2);
			$py = $this->getSurfaceY($px, $pz);
			if($py <= 62 or $py >= 92){
				continue;
			}
			if($this->level->getBlockIdAt($px, $py, $pz) === Block::GRASS and $this->level->getBlockIdAt($px, $py + 1, $pz) === Block::AIR){
				$this->setBlock($px, $py + 1, $pz, Block::PUMPKIN, $random->nextBoundedInt(4));
			}
		}
	}

	private function scatterSugarCane(int $baseX, int $baseZ, Random $random, int $attempts) : void{
		for($i = 0; $i < $attempts; ++$i){
			$x = $baseX + $random->nextRange(2, 13);
			$z = $baseZ + $random->nextRange(2, 13);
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
					$this->setBlock($x, $y + $h, $z, Block::SUGARCANE_BLOCK, 0);
				}else{
					break;
				}
			}
		}
	}

	private function scatterDesertDetails(int $baseX, int $baseZ, Random $random) : void{
		for($i = 0; $i < 4; ++$i){
			$x = $baseX + $random->nextRange(2, 13);
			$z = $baseZ + $random->nextRange(2, 13);
			$y = $this->getSurfaceY($x, $z);
			if($y <= 62 or $y >= 110){
				continue;
			}
			if($this->level->getBlockIdAt($x, $y, $z) !== Block::SAND or $this->level->getBlockIdAt($x, $y + 1, $z) !== Block::AIR){
				continue;
			}

			if($i < 2 and $random->nextBoundedInt(2) === 0){
				$this->setBlock($x, $y + 1, $z, Block::DEAD_BUSH, 0);
			}elseif($i >= 2 and $random->nextBoundedInt(4) === 0){
				// Cacti require open horizontal clearance (zero adjacent blocks)
				if(
					!BlockFactory::$solid[$this->level->getBlockIdAt($x + 1, $y + 1, $z)] and
					!BlockFactory::$solid[$this->level->getBlockIdAt($x - 1, $y + 1, $z)] and
					!BlockFactory::$solid[$this->level->getBlockIdAt($x, $y + 1, $z + 1)] and
					!BlockFactory::$solid[$this->level->getBlockIdAt($x, $y + 1, $z - 1)]
				){
					$h = $random->nextRange(2, 3);
					for($k = 1; $k <= $h; ++$k){
						if($this->level->getBlockIdAt($x, $y + $k, $z) === Block::AIR){
							$this->setBlock($x, $y + $k, $z, Block::CACTUS, 0);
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
