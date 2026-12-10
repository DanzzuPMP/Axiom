<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\level\generator\populator;

use pocketmine\block\Block;
use pocketmine\block\Sapling;
use pocketmine\level\biome\Biome;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\object\BigTree;
use pocketmine\level\generator\object\BirchTree;
use pocketmine\level\generator\object\JungleTree;
use pocketmine\level\generator\object\OakTree;
use pocketmine\level\generator\object\SpruceTree;
use pocketmine\level\generator\object\Tree as ObjectTree;
use pocketmine\utils\Random;
use function abs;
use function min;

class Tree extends Populator{
	private $level;
	private $randomAmount = 1;
	private $baseAmount = 0;

	private $type;

	public function __construct($type = Sapling::OAK){
		$this->type = $type;
	}

	public function setRandomAmount($amount){
		$this->randomAmount = $amount;
	}

	public function setBaseAmount($amount){
		$this->baseAmount = $amount;
	}

	public function populate(ChunkManager $level, int $chunkX, int $chunkZ, Random $random){
		$this->level = $level;
		$seed = $level->getSeed();
		$clipped = new ClippedChunkManager($level, $chunkX, $chunkZ);

		// Evaluate 3x3 neighbor chunks deterministically and clip writes strictly to ($chunkX, $chunkZ)
		for($nx = $chunkX - 1; $nx <= $chunkX + 1; ++$nx){
			for($nz = $chunkZ - 1; $nz <= $chunkZ + 1; ++$nz){
				$nChunk = $level->getChunk($nx, $nz);
				if($nChunk === null){
					continue;
				}
				$nr = new Random(self::chunkTreeSeed($nx, $nz, $seed, (int) $this->type));
				$amount = $nr->nextRange(0, $this->randomAmount) + $this->baseAmount;
				$centerBiome = $nChunk->getBiomeId(8, 8);
				if($centerBiome === Biome::PLAINS && $this->type === Sapling::OAK){
					// Alternate between open green meadows (~60%) and denser medieval oak copses (~40%)
					$groveHash = self::chunkTreeSeed($nx >> 1, $nz >> 1, $seed, 0x5A3F);
					if(($groveHash % 5) >= 2){
						$amount = ($groveHash % 10 === 0) ? 1 : 0;
					}else{
						$amount = $nr->nextRange(2, max(2, $this->randomAmount + 1));
					}
				}
				$placed = [];

				for($i = 0; $i < $amount; ++$i){
					$x = $nr->nextRange($nx << 4, ($nx << 4) + 15);
					$z = $nr->nextRange($nz << 4, ($nz << 4) + 15);
					// Skip trees far outside this chunk's possible canopy radius
					if(
						$x < ($chunkX << 4) - 5 or $x > (($chunkX << 4) + 20) or
						$z < ($chunkZ << 4) - 5 or $z > (($chunkZ << 4) + 20)
					){
						continue;
					}

					$colBiome = $nChunk->getBiomeId($x & 0x0f, $z & 0x0f);
					if(!$this->isBiomeAllowed($colBiome)){
						continue;
					}

					// Allow tighter natural clustering inside groves while preventing overlapping trunks
					$minGap = ($colBiome === Biome::PLAINS || $colBiome === Biome::FOREST) ? 2 : 3;
					$tooClose = false;
					foreach($placed as [$px, $pz]){
						if(abs($x - $px) <= $minGap and abs($z - $pz) <= $minGap){
							$tooClose = true;
							break;
						}
					}
					if($tooClose){
						continue;
					}

					$y = $this->getHighestWorkableBlock($x, $z);
					if($y === -1 or $y >= min(110, $level->getWorldHeight() - 16)){
						continue;
					}
					if(!$this->hasTerrainClearance($x, $y, $z)){
						continue;
					}

					$placed[] = [$x, $z];
					$tr = new Random(self::chunkTreeSeed($x, $z, $seed, 0x71 + $i));
					$this->placeTreeObject($clipped, $x, $y, $z, $tr, $colBiome);
				}
			}
		}
	}

	private function placeTreeObject(ChunkManager $target, int $x, int $y, int $z, Random $random, int $biomeId = Biome::FOREST) : void{
		switch($this->type){
			case Sapling::SPRUCE:
				$tree = new SpruceTree();
				break;
			case Sapling::BIRCH:
				$tree = $random->nextBoundedInt(39) === 0 ? new BirchTree(true) : new BirchTree();
				break;
			case Sapling::JUNGLE:
				$tree = new JungleTree();
				break;
			case Sapling::ACACIA:
			case Sapling::DARK_OAK:
				return;
			default:
				$bigChance = ($biomeId === Biome::PLAINS) ? ($random->nextBoundedInt(100) < 62) : ($random->nextBoundedInt(100) < 28);
				if($bigChance){
					$big = new BigTree();
					$big->treeHeight = $random->nextRange(8, 12);
					$tree = $big;
				}else{
					$tree = new OakTree();
				}
				break;
		}
		if($y + $tree->treeHeight + 4 >= $target->getWorldHeight()){
			return;
		}
		$tree->placeObject($target, $x, $y, $z, $random);
	}

	private static function chunkTreeSeed(int $x, int $z, int $seed, int $salt) : int{
		$h = (($x * 374761393) ^ ($z * 668265263) ^ ($seed & 0xffffffff) ^ ($salt * 2654435761)) & 0x7fffffff;
		return ($h ^ ($h >> 15)) & 0x7fffffff;
	}

	private function isBiomeAllowed(int $biomeId) : bool{
		switch($this->type){
			case Sapling::SPRUCE:
				return $biomeId === Biome::TAIGA
					or $biomeId === Biome::ICE_PLAINS
					or $biomeId === Biome::MOUNTAINS
					or $biomeId === Biome::SMALL_MOUNTAINS;
			case Sapling::BIRCH:
				return $biomeId === Biome::BIRCH_FOREST or $biomeId === Biome::FOREST;
			default:
				return $biomeId === Biome::FOREST
					or $biomeId === Biome::PLAINS
					or $biomeId === Biome::SWAMP;
		}
	}

	private function hasTerrainClearance(int $x, int $y, int $z) : bool{
		for($yy = 1; $yy <= 6; ++$yy){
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

	private function getHighestWorkableBlock(int $x, int $z) : int{
		$maxY = $this->level->getWorldHeight() - 1;
		$chunk = $this->level->getChunk($x >> 4, $z >> 4);
		$start = $chunk !== null ? min($maxY, $chunk->getHighestBlockAt($x & 0x0f, $z & 0x0f) + 2) : $maxY;

		for($y = $start; $y > 40; --$y){
			$b = $this->level->getBlockIdAt($x, $y, $z);
			if($b === Block::DIRT or $b === Block::GRASS or $b === Block::PODZOL){
				return $y + 1;
			}elseif(
				$b !== Block::AIR and
				$b !== Block::SNOW_LAYER and
				$b !== Block::LEAVES and
				$b !== Block::LEAVES2 and
				$b !== Block::LOG and
				$b !== Block::TALL_GRASS and
				$b !== Block::VINE
			){
				return -1;
			}
		}

		return -1;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
