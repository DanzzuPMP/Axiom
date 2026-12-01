<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\level\generator\normal;

use pocketmine\block\Block;
use pocketmine\block\BlockFactory;
use pocketmine\level\biome\Biome;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\Generator;
use pocketmine\level\generator\noise\Simplex;
use pocketmine\level\generator\object\OreType;
use pocketmine\level\generator\populator\Cave;
use pocketmine\level\generator\populator\Ore;
use pocketmine\level\generator\populator\Populator;
use pocketmine\level\generator\populator\VanillaDetailPopulator;
use pocketmine\level\generator\populator\VillagePopulator;
use pocketmine\math\Vector3;
use pocketmine\utils\Random;
use function abs;
use function floor;
use function max;
use function min;
use function pow;
use function round;
use function sin;

class Normal extends Generator{

	/** @var Populator[] */
	private array $populators = [];
	private int $waterHeight = 62;

	private Simplex $noiseContinent;
	private Simplex $noiseErosion;
	private Simplex $noiseRidge;
	private Simplex $noiseRiver;
	private Simplex $noiseTemperature;
	private Simplex $noiseRainfall;
	private Simplex $noiseDetail;
	private Simplex $noiseCliff;

	public function __construct(array $options = []){
	}

	public function getName() : string{
		return "normal";
	}

	public function getSettings() : array{
		return [];
	}

	public function init(ChunkManager $level, Random $random) : void{
		parent::init($level, $random);
		$seed = $this->level->getSeed();

		$this->random->setSeed($seed ^ 0x13572468);
		$this->noiseContinent = new Simplex($this->random, 3, 0.5, 1 / 1150);

		$this->random->setSeed($seed ^ 0x24681357);
		$this->noiseErosion = new Simplex($this->random, 3, 0.5, 1 / 720);

		$this->random->setSeed($seed ^ 0x9e3779b9);
		$this->noiseRidge = new Simplex($this->random, 3, 0.5, 1 / 420);

		$this->random->setSeed($seed ^ 0x517cc1b7);
		$this->noiseRiver = new Simplex($this->random, 2, 0.5, 1 / 640);

		$this->random->setSeed($seed ^ 0x7f4a7c15);
		$this->noiseTemperature = new Simplex($this->random, 2, 0.5, 1 / 920);

		$this->random->setSeed($seed ^ 0x3c6ef372);
		$this->noiseRainfall = new Simplex($this->random, 2, 0.5, 1 / 880);

		$this->random->setSeed($seed ^ 0xdeadbeef);
		$this->noiseDetail = new Simplex($this->random, 3, 0.5, 1 / 68);

		$this->random->setSeed($seed ^ 0x6a09e667);
		$this->noiseCliff = new Simplex($this->random, 2, 0.5, 1 / 28);

		$this->populators = [];
		$this->populators[] = new Cave();

		$ores = new Ore();
		$ores->setOreTypes([
			new OreType(BlockFactory::get(Block::COAL_ORE), 22, 16, 4, 144),
			new OreType(BlockFactory::get(Block::IRON_ORE), 22, 8, 2, 88),
			new OreType(BlockFactory::get(Block::REDSTONE_ORE), 8, 7, 1, 20),
			new OreType(BlockFactory::get(Block::LAPIS_ORE), 2, 6, 4, 34),
			new OreType(BlockFactory::get(Block::GOLD_ORE), 3, 8, 2, 34),
			new OreType(BlockFactory::get(Block::DIAMOND_ORE), 2, 7, 1, 16),
			new OreType(BlockFactory::get(Block::DIRT), 18, 28, 8, 128),
			new OreType(BlockFactory::get(Block::GRAVEL), 12, 16, 4, 128),
		]);
		$this->populators[] = $ores;
		$this->populators[] = new VanillaDetailPopulator();
		$this->populators[] = new VillagePopulator(function(int $wx, int $wz) : array{
			$col = $this->sampleColumn($wx, $wz);
			return [(int) round($col[0]), $col[1]];
		});
	}

	public function generateChunk(int $chunkX, int $chunkZ) : void{
		$this->random->setSeed(0xdeadbeef ^ ($chunkX << 8) ^ $chunkZ ^ $this->level->getSeed());
		$chunk = $this->level->getChunk($chunkX, $chunkZ);
		if($chunk === null){
			return;
		}
		$maxY = min($this->level->getWorldHeight() - 1, 235);
		$baseX = $chunkX << 4;
		$baseZ = $chunkZ << 4;

		// Sample 17x17 grid once so slope calculations along chunk edges are exact
		$heights = [];
		$biomes = [];
		$continents = [];
		$temps = [];
		$details = [];

		for($x = 0; $x <= 16; ++$x){
			$wx = $baseX + $x;
			for($z = 0; $z <= 16; ++$z){
				[$h, $b, $c, $t, $d] = $this->sampleColumn($wx, $baseZ + $z);
				$heights[$x][$z] = $h;
				$biomes[$x][$z] = $b;
				$continents[$x][$z] = $c;
				$temps[$x][$z] = $t;
				$details[$x][$z] = $d;
			}
		}

		for($x = 0; $x < 16; ++$x){
			$wx = $baseX + $x;
			for($z = 0; $z < 16; ++$z){
				$wz = $baseZ + $z;
				$biomeId = $biomes[$x][$z];
				$chunk->setBiomeId($x, $z, $biomeId);

				$surfaceFloat = $heights[$x][$z];
				$surfaceY = max(4, min($maxY, (int) round($surfaceFloat)));
				$slope = max(
					abs($heights[$x + 1][$z] - $surfaceFloat),
					abs($heights[$x][$z + 1] - $surfaceFloat)
				);
				$cVal = $continents[$x][$z];
				$tVal = $temps[$x][$z];
				$dVal = $details[$x][$z];
				$accent = $this->noiseCliff->noise2D($wx, $wz, true);

				// Bedrock floor with classic uneven jitter
				$chunk->setBlockId($x, 0, $z, Block::BEDROCK);
				$bedrockTop = ($this->random->nextBoundedInt(4) === 0) ? 3 : (($this->random->nextBoundedInt(2) === 0) ? 2 : 1);
				for($y = 1; $y <= $bedrockTop; ++$y){
					$chunk->setBlockId($x, $y, $z, Block::BEDROCK);
				}

				// Determine top geological cover layers cleanly per biome, slope, & altitude
				[$topId, $topMeta, $subId, $subMeta, $depth, $snowCap] = $this->resolveSurfaceLayers(
					$biomeId,
					$surfaceY,
					$slope,
					$cVal,
					$tVal,
					$dVal,
					$accent
				);

				$stoneLimit = max($bedrockTop, $surfaceY - $depth);
				for($y = $bedrockTop + 1; $y <= $stoneLimit; ++$y){
					$chunk->setBlockId($x, $y, $z, Block::STONE);
				}
				for($y = $stoneLimit + 1; $y < $surfaceY; ++$y){
					$chunk->setBlock($x, $y, $z, $subId, $subMeta);
				}
				if($surfaceY > $bedrockTop){
					$chunk->setBlock($x, $surfaceY, $z, $topId, $topMeta);
				}

				// Water fill + snow layer / packed ice caps
				if($surfaceY < $this->waterHeight){
					for($y = $surfaceY + 1; $y <= $this->waterHeight; ++$y){
						$chunk->setBlockId($x, $y, $z, Block::STILL_WATER);
					}
					if($biomeId === Biome::ICE_PLAINS && $tVal < -0.45 && $surfaceY >= 56){
						$chunk->setBlockId($x, $this->waterHeight, $z, Block::ICE);
					}
				}elseif($snowCap && $surfaceY + 1 <= $maxY){
					$chunk->setBlockId($x, $surfaceY + 1, $z, Block::SNOW_LAYER);
				}
			}
		}
	}

	public function populateChunk(int $chunkX, int $chunkZ) : void{
		$this->random->setSeed(0xdeadbeef ^ ($chunkX << 8) ^ $chunkZ ^ $this->level->getSeed());
		foreach($this->populators as $populator){
			$populator->populate($this->level, $chunkX, $chunkZ, $this->random);
		}

		$chunk = $this->level->getChunk($chunkX, $chunkZ);
		if($chunk !== null){
			$biome = Biome::getBiome($chunk->getBiomeId(7, 7));
			$biome->populateChunk($this->level, $chunkX, $chunkZ, $this->random);
		}
	}

	public function getSpawn() : Vector3{
		$originX = 128;
		$originZ = 128;

		// Deterministic outward spiral search to guarantee dry scenic land at spawn
		for($radius = 0; $radius <= 1024; $radius += 16){
			$steps = $radius === 0 ? 1 : max(8, (int) ($radius / 8));
			for($i = 0; $i < $steps; ++$i){
				$angle = ($i / $steps) * 6.28318530718;
				$wx = $originX + (int) round(cos($angle) * $radius);
				$wz = $originZ + (int) round(sin($angle) * $radius);
				[$h, $biomeId] = $this->sampleColumn($wx, $wz);
				$y = (int) round($h);
				if($y >= 64 && $y <= 88 && $biomeId !== Biome::OCEAN && $biomeId !== Biome::RIVER && $biomeId !== Biome::SWAMP){
					return new Vector3($wx + 0.5, $y + 1, $wz + 0.5);
				}
			}
		}

		return new Vector3(128.5, 80, 128.5);
	}

	/**
	 * Multi-noise evaluation inspired by Larion splines:
	 * Returns [surfaceHeight, biomeId, continent, temperature, detail]
	 *
	 * @return array{float, int, float, float, float}
	 */
	private function sampleColumn(int $wx, int $wz) : array{
		$cont = $this->clamp($this->noiseContinent->noise2D($wx, $wz, true) * 1.45, -1.0, 1.0);
		$eros = $this->clamp($this->noiseErosion->noise2D($wx, $wz, true) * 1.45, -1.0, 1.0);
		$ridgeRaw = $this->clamp($this->noiseRidge->noise2D($wx, $wz, true) * 1.4, -1.0, 1.0);
		$temp = $this->clamp($this->noiseTemperature->noise2D($wx, $wz, true) * 1.4, -1.0, 1.0);
		$rain = $this->clamp($this->noiseRainfall->noise2D($wx, $wz, true) * 1.4, -1.0, 1.0);
		$detail = $this->noiseDetail->noise2D($wx, $wz, true);

		// Sharp folded mountain ridges + rolling hills
		$ridge = pow(max(0.0, 1.0 - abs($ridgeRaw) * 1.35), 1.5);
		$hillWave = $this->clamp(1.0 - abs($ridgeRaw), 0.0, 1.0);

		// Base elevation from continentalness: ocean -> coastal shelf -> inland plains
		if($cont < -0.22){
			$oceanDepth = (-0.22 - $cont) / 0.78;
			$baseY = 58.0 - 20.0 * $oceanDepth + 2.5 * $detail;
		}elseif($cont < 0.05){
			$t = $this->smoothstep(-0.22, 0.05, $cont);
			$baseY = 58.0 + 7.5 * $t + 1.8 * $detail;
		}else{
			$inland = ($cont - 0.05) / 0.95;
			$baseY = 65.5 + 9.0 * $inland + 4.5 * $hillWave + 3.2 * $detail;
		}

		// Dramatic mountain uplift when erosion is low and we are inland
		$mountaininess = $this->smoothstep(0.18, -0.58, $eros) * $this->smoothstep(-0.02, 0.32, $cont);
		$peakBoost = $mountaininess * (12.0 + 72.0 * $ridge);
		$surfaceY = $baseY + $peakBoost;

		// Larion-style wind-swept dunes in hot dry deserts
		$isDesertZone = ($temp > 0.34 && $rain < -0.04 && $cont > 0.02);
		if($isDesertZone){
			$duneFactor = $this->smoothstep(0.34, 0.56, $temp) * $this->smoothstep(-0.04, -0.26, $rain);
			$dune = 0.5 + 0.5 * sin($wz * 0.065 + $detail * 4.5);
			$surfaceY += $duneFactor * (4.8 * $dune + 1.8 * $detail);
		}

		// Flat wet swamp basins with shallow pools
		$isSwampZone = ($cont > 0.0 && $cont < 0.24 && $rain > 0.28 && $mountaininess < 0.18 && $temp > -0.15);
		if($isSwampZone){
			$swampMask = $this->smoothstep(0.26, 0.42, $rain) * $this->smoothstep(0.24, 0.10, $cont);
			$targetSwamp = 61.6 + 2.4 * $detail;
			$surfaceY = $surfaceY * (1.0 - $swampMask) + $targetSwamp * $swampMask;
		}

		// Meandering continuous rivers carved smoothly on non-mountain inland terrain
		$riverSample = abs($this->noiseRiver->noise2D($wx + 1700, $wz - 1300, true));
		$riverBand = $this->smoothstep(0.064, 0.014, $riverSample);
		$riverMask = $riverBand * $this->smoothstep(28.0, 4.0, $peakBoost) * $this->smoothstep(-0.08, 0.05, $cont);
		if($riverMask > 0.01){
			$bedY = 55.8 + 1.5 * $detail;
			$surfaceY = $surfaceY * (1.0 - $riverMask) + $bedY * $riverMask;
		}

		// Select cross-edition compatible biome ID
		if($cont < -0.14 && $surfaceY < 61.5){
			$biomeId = Biome::OCEAN;
		}elseif($riverMask > 0.45 && $surfaceY <= 63.0){
			$biomeId = Biome::RIVER;
		}elseif(($mountaininess * $ridge) > 0.38 || $surfaceY >= 106.0){
			$biomeId = Biome::MOUNTAINS;
		}elseif($mountaininess > 0.26 || $surfaceY >= 86.0){
			$biomeId = Biome::SMALL_MOUNTAINS;
		}elseif($temp < -0.34){
			$biomeId = $rain > 0.05 ? Biome::TAIGA : Biome::ICE_PLAINS;
		}elseif($isDesertZone){
			$biomeId = Biome::DESERT;
		}elseif($isSwampZone){
			$biomeId = Biome::SWAMP;
		}elseif($rain > 0.10){
			$biomeId = ($temp > 0.05 && $detail > 0.0) ? Biome::BIRCH_FOREST : Biome::FOREST;
		}else{
			$biomeId = Biome::PLAINS;
		}

		return [$surfaceY, $biomeId, $cont, $temp, $detail];
	}

	/**
	 * Determines top block, sub-surface block, cover depth, and snow cap cleanly without post-pass artifacting.
	 *
	 * @return array{int, int, int, int, int, bool}
	 */
	private function resolveSurfaceLayers(
		int $biomeId,
		int $y,
		float $slope,
		float $continent,
		float $temp,
		float $detail,
		float $accent
	) : array{
		// Steep cliffs expose stone with gravel/cobble ledges
		if($slope >= 3.2){
			if($y >= 122 && $slope < 4.5 && $temp < 0.2){
				return [Block::SNOW_BLOCK, 0, Block::STONE, 0, 2, false];
			}
			$cliffTop = $accent > 0.45 ? Block::GRAVEL : ($accent < -0.55 ? Block::COBBLESTONE : Block::STONE);
			return [$cliffTop, 0, Block::STONE, 0, 1, false];
		}

		// Desert
		if($biomeId === Biome::DESERT){
			return [Block::SAND, 0, Block::SANDSTONE, 0, 4, false];
		}

		// Underwater riverbeds, ocean floors, and coastal sandy beaches
		if($y <= 61){
			if($biomeId === Biome::RIVER || $biomeId === Biome::SWAMP){
				if($accent > 0.35){
					return [Block::CLAY_BLOCK, 0, Block::DIRT, 0, 3, false];
				}
				$bed = $accent < -0.15 ? Block::GRAVEL : Block::SAND;
				return [$bed, 0, Block::DIRT, 0, 3, false];
			}
			$oceanBed = $accent > 0.20 ? Block::SAND : ($accent < -0.35 ? Block::CLAY_BLOCK : Block::GRAVEL);
			return [$oceanBed, 0, Block::GRAVEL, 0, 3, false];
		}

		// Natural sandy beaches along ocean coastlines (62..65)
		if($y <= 65 && $continent < 0.03 && $biomeId !== Biome::ICE_PLAINS && $biomeId !== Biome::SWAMP && $biomeId !== Biome::TAIGA){
			return [Block::SAND, 0, Block::SANDSTONE, 0, 4, false];
		}

		// High alpine summits: snow blocks + occasional packed ice above 122
		if($y >= 122){
			if($accent > 0.52 && $y >= 134){
				return [Block::PACKED_ICE, 0, Block::STONE, 0, 3, false];
			}
			if($y >= 128 || $temp < 0.15){
				return [Block::SNOW_BLOCK, 0, Block::STONE, 0, 3, true];
			}
			return [Block::GRAVEL, 0, Block::STONE, 0, 2, false];
		}

		// Cold Ice Plains & Taiga
		if($biomeId === Biome::ICE_PLAINS){
			return [Block::GRASS, 0, Block::DIRT, 0, 4, true];
		}

		if($biomeId === Biome::TAIGA){
			// Geophilic-inspired podzol & coarse dirt forest floor patches
			$top = Block::GRASS;
			$topMeta = 0;
			if($accent > 0.18){
				$top = Block::PODZOL;
			}elseif($accent < -0.35){
				$top = Block::DIRT;
				$topMeta = 1; // Coarse dirt
			}
			return [$top, $topMeta, Block::DIRT, 0, 4, $temp < -0.44 || $y >= 98];
		}

		// Temperate Forests, Plains, Swamp, Foothills
		if(($biomeId === Biome::FOREST || $biomeId === Biome::BIRCH_FOREST) && $accent < -0.48){
			return [Block::DIRT, 1, Block::DIRT, 0, 4, false]; // Occasional coarse dirt path/clearing
		}

		if($biomeId === Biome::SWAMP && $y === 62 && $detail < -0.15){
			return [Block::DIRT, 0, Block::CLAY_BLOCK, 0, 3, false];
		}

		return [Block::GRASS, 0, Block::DIRT, 0, 4, false];
	}

	private function smoothstep(float $edge0, float $edge1, float $x) : float{
		$t = $this->clamp(($x - $edge0) / ($edge1 - $edge0), 0.0, 1.0);
		return $t * $t * (3.0 - 2.0 * $t);
	}

	private function clamp(float $val, float $min, float $max) : float{
		return $val < $min ? $min : ($val > $max ? $max : $val);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
