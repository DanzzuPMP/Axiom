<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\level\generator\normal;

use pocketmine\block\Block;
use pocketmine\block\CoalOre;
use pocketmine\block\DiamondOre;
use pocketmine\block\Dirt;
use pocketmine\block\GoldOre;
use pocketmine\block\Gravel;
use pocketmine\block\IronOre;
use pocketmine\block\LapisOre;
use pocketmine\block\RedstoneOre;
use pocketmine\block\Stone;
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
use function cos;
use function max;
use function min;
use function round;
use function sin;
use function sqrt;
use function tanh;

class Normal extends Generator{

	/** Soft plateau threshold where mountain slopes begin smoothly compressing */
	private const MOUNTAIN_SOFT_START = 100.0;
	/** Hard upper asymptotic ceiling so peaks always stay buildable well below 128 in 0.15.10 */
	private const MOUNTAIN_SOFT_CEILING = 114.5;

	/** @var Populator[] */
	private $populators = [];
	/** @var int */
	private $waterHeight = 62;

	/** @var Populator[] */
	private $generationPopulators = [];

	/** @var Simplex */
	private $noiseContinent;
	/** @var Simplex */
	private $noiseErosion;
	/** @var Simplex */
	private $noiseRidge;
	/** @var Simplex */
	private $noiseRiver;
	/** @var Simplex */
	private $noiseTemperature;
	/** @var Simplex */
	private $noiseRainfall;
	/** @var Simplex */
	private $noiseWarpX;
	/** @var Simplex */
	private $noiseWarpZ;
	/** @var Simplex */
	private $noiseUplift;
	/** @var Simplex */
	private $noiseDetail;
	/** @var Simplex */
	private $noiseFloor;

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

		$seed = $random->getSeed();

		// Large-scale domain warp for smooth, sweeping climate & geological borders
		$this->noiseWarpX = new Simplex(new Random($seed ^ 0x1A2B3C4D), 2, 0.45, 1 / 240);
		$this->noiseWarpZ = new Simplex(new Random($seed ^ 0x4D3C2B1A), 2, 0.45, 1 / 240);

		// Macro landforms: expansive continents, coastal shelves, oceans
		$this->noiseContinent = new Simplex(new Random($seed ^ 0x1F2E3D4C), 4, 0.48, 1 / 880);
		$this->noiseErosion   = new Simplex(new Random($seed ^ 0x5A6B7C8D), 4, 0.46, 1 / 380);
		$this->noiseUplift    = new Simplex(new Random($seed ^ 0x2B4C6D8E), 2, 0.45, 1 / 840);
		$this->noiseRidge     = new Simplex(new Random($seed ^ 0x9E8D7C6B), 4, 0.48, 1 / 210);
		$this->noiseRiver     = new Simplex(new Random($seed ^ 0x3C4D5E6F), 3, 0.45, 1 / 560);

		// Macro climate: cohesive warm/temperate/cold & dry/wet zones (zero small speckles)
		$this->noiseTemperature = new Simplex(new Random($seed ^ 0x71625344), 3, 0.45, 1 / 1220);
		$this->noiseRainfall    = new Simplex(new Random($seed ^ 0x44352617), 3, 0.45, 1 / 1140);

		// Coherent local micro variation & surface floor patches (never overrides biome type!)
		$this->noiseDetail = new Simplex(new Random($seed ^ 0x13572468), 3, 0.45, 1 / 78);
		$this->noiseFloor  = new Simplex(new Random($seed ^ 0x86427531), 2, 0.45, 1 / 40);

		$ores = new Ore();
		$ores->setOreTypes([
			new OreType(new CoalOre(), 20, 16, 0, 114),
			new OreType(new IronOre(), 20, 8, 0, 68),
			new OreType(new RedstoneOre(), 8, 7, 0, 18),
			new OreType(new LapisOre(), 1, 6, 0, 32),
			new OreType(new GoldOre(), 2, 8, 0, 34),
			new OreType(new DiamondOre(), 1, 7, 0, 16),
			new OreType(new Dirt(), 8, 28, 0, 108),
			new OreType(new Gravel(), 6, 28, 0, 108),
			new OreType(new Stone(Stone::GRANITE), 8, 28, 0, 104),
			new OreType(new Stone(Stone::DIORITE), 8, 28, 0, 104),
			new OreType(new Stone(Stone::ANDESITE), 8, 28, 0, 104)
		]);
		$this->populators[] = $ores;

		$cave = new Cave();
		$this->populators[] = $cave;

		$detail = new VanillaDetailPopulator();
		$this->populators[] = $detail;

		$village = new VillagePopulator();
		$this->populators[] = $village;
	}

	private static function clamp(float $v, float $min, float $max) : float{
		return $v < $min ? $min : ($v > $max ? $max : $v);
	}

	private static function smoothstep(float $edge0, float $edge1, float $x) : float{
		$t = self::clamp(($x - $edge0) / ($edge1 - $edge0), 0.0, 1.0);
		return $t * $t * (3.0 - 2.0 * $t);
	}

	private static function lerp(float $a, float $b, float $t) : float{
		return $a + ($b - $a) * $t;
	}

	private static function softCap(float $h, float $start, float $ceiling) : float{
		if($h <= $start){
			return $h;
		}
		$span = $ceiling - $start;
		return $start + $span * tanh(($h - $start) / ($span * 1.45));
	}

	/**
	 * Evaluate continuous TerraForged-inspired column properties at world coordinates.
	 *
	 * @return array{0:float,1:int,2:float,3:float,4:float,5:float,6:float,7:float}
	 *         [height, biomeId, detail, floorPatch, riverMask, temp, rain, duneMask]
	 */
	private function sampleColumn(int $wx, int $wz) : array{
		// Domain-warp coordinates for natural, sweeping borders instead of grid artifacts
		$warpX = $this->noiseWarpX->noise2D($wx, $wz, true) * 22.0;
		$warpZ = $this->noiseWarpZ->noise2D($wx, $wz, true) * 22.0;
		$cwx = $wx + $warpX;
		$cwz = $wz + $warpZ;

		// Smaller secondary warp for landmass coastlines
		$lwx = $wx + $warpX * 0.55;
		$lwz = $wz + $warpZ * 0.55;

		$continent = $this->noiseContinent->noise2D($lwx, $lwz, true);
		$erosion   = $this->noiseErosion->noise2D($lwx, $lwz, true);
		$upliftRaw = $this->noiseUplift->noise2D($cwx, $cwz, true);
		$temp      = $this->noiseTemperature->noise2D($cwx, $cwz, true);
		$rain      = $this->noiseRainfall->noise2D($cwx, $cwz, true);
		$detail    = $this->noiseDetail->noise2D($wx, $wz, true);
		$floor     = $this->noiseFloor->noise2D($wx, $wz, true);

		// Ridged noise for natural mountain chains (smoothly folded, zero spiky artifacts)
		$ridgeRaw   = $this->noiseRidge->noise2D($wx + $warpX * 0.35, $wz + $warpZ * 0.35, true);
		$ridgeFold  = 1.0 - abs($ridgeRaw);
		$ridgeShape = $ridgeFold * $ridgeFold;

		// Pure macro uplift belt without high-freq jitter so foothills & peaks form broad clean ranges
		$upliftBelt = self::clamp(1.0 - abs($upliftRaw) * 2.05, 0.0, 1.0);
		$upliftBelt = $upliftBelt * $upliftBelt;

		// Inland mask ensures mountain chains rise smoothly inland rather than forming abrupt ocean walls
		$inlandMask = self::smoothstep(-0.16, 0.12, $continent);

		// Terrain regime weights
		$hillWeight     = self::smoothstep(0.18, 0.54, $upliftBelt) * $inlandMask;
		$mountainWeight = self::smoothstep(0.46, 0.78, $upliftBelt) * self::smoothstep(-0.02, 0.16, $continent);

		// Wetland factor: lush low basins in humid temperate zones away from hills
		$swampWeight = self::smoothstep(0.16, 0.42, $rain)
			* self::smoothstep(-0.16, 0.14, $temp)
			* (1.0 - self::smoothstep(0.08, 0.34, $upliftBelt))
			* self::smoothstep(-0.18, -0.02, $continent)
			* (1.0 - self::smoothstep(0.16, 0.44, $continent));

		// Desert dune factor: arid warm regions with gentle rotated curving ergs
		$desertWeight = self::smoothstep(0.14, 0.34, $temp)
			* self::smoothstep(0.06, -0.18, $rain)
			* $inlandMask
			* (1.0 - $mountainWeight * 0.85);

		// 1. Base continental land vs ocean shelf
		$oceanFloor = 41.0 + ($continent + 0.5) * 18.0 + $erosion * 3.5 + $detail * 1.4;
		$coastalShelf = 60.5 + ($continent + 0.16) * 20.0 + $erosion * 2.2 + $detail * 1.2;
		$plainsBase = 64.2 + self::clamp($continent, 0.0, 1.0) * 4.5 + $erosion * 2.8 + $detail * 1.6;

		$landBlend = self::smoothstep(-0.28, -0.11, $continent);
		$shoreBlend = self::smoothstep(-0.16, 0.04, $continent);
		$baseHeight = self::lerp($oceanFloor, $coastalShelf, $landBlend);
		$baseHeight = self::lerp($baseHeight, $plainsBase, $shoreBlend);

		// 2. Smooth wetland basins (gentle shallow water pools + raised dry banks)
		if($swampWeight > 0.001){
			$swampPool = 61.2 + $detail * 1.45 + $floor * 1.1;
			$baseHeight = self::lerp($baseHeight, $swampPool, $swampWeight * 0.82);
		}

		// 3. Diagonal curving desert dunes (never axis-aligned!)
		if($desertWeight > 0.001){
			$rotCoord = ($wx * 0.71 + $wz * 0.70) * 0.048 + $erosion * 2.4 + $floor * 1.2;
			$duneWave = sin($rotCoord) * 0.65 + cos($rotCoord * 0.43 + $detail) * 0.35;
			$duneHeight = 66.0 + $duneWave * 4.2 + max(0.0, $continent) * 4.0;
			$baseHeight = self::lerp($baseHeight, $duneHeight, $desertWeight * 0.78);
		}

		// 4. Rolling hills (smoothly undulating foothills)
		$hillHeight = $baseHeight + $hillWeight * (10.0 + $ridgeShape * 12.0 + max(0.0, $erosion) * 5.0);

		// 5. Mountain chains (dramatic ridges capped softly well under 128)
		$mountainHeight = $hillHeight + $mountainWeight * (20.0 + $ridgeShape * 34.0 + abs($erosion) * 6.0);

		// 6. Continuous meandering rivers (fade out gracefully in high alpine peaks & deep ocean)
		$riverVal = abs($this->noiseRiver->noise2D($cwx * 0.92, $cwz * 0.92, true) + $detail * 0.014);
		$riverTerrainFade = $inlandMask * (1.0 - self::smoothstep(0.45, 0.78, $upliftBelt));
		// Outer floodplain depression & inner river channel
		$floodplain = (1.0 - self::smoothstep(0.030, 0.095, $riverVal)) * $riverTerrainFade;
		$channel    = (1.0 - self::smoothstep(0.016, 0.038, $riverVal)) * $riverTerrainFade;

		$height = $mountainHeight;
		if($floodplain > 0.001){
			$bankTarget = min($height, 64.5 + $detail * 0.8);
			$height = self::lerp($height, $bankTarget, $floodplain * 0.68);
		}
		if($channel > 0.001){
			$bedDepth = 55.2 + $detail * 1.3;
			$height = self::lerp($height, min($height, $bedDepth), $channel * 0.96);
		}

		// Apply soft ceiling so zero peaks ever flatten/clip against 128 in 0.15.10
		$height = self::softCap($height, self::MOUNTAIN_SOFT_START, self::MOUNTAIN_SOFT_CEILING);
		$height = self::clamp($height, 36.0, 115.0);

		// Cohesive Biome Selection (NO high-frequency $detail confetti inside biomes!)
		if($continent < -0.175){
			$biomeId = Biome::OCEAN;
		}elseif($channel > 0.56 and $height < 64.5){
			$biomeId = Biome::RIVER;
		}elseif($mountainWeight > 0.30){
			$biomeId = Biome::MOUNTAINS;
		}elseif($hillWeight > 0.58 and $upliftBelt > 0.36){
			$biomeId = Biome::SMALL_MOUNTAINS;
		}elseif($swampWeight > 0.22){
			$biomeId = Biome::SWAMP;
		}elseif($temp < -0.22){
			$biomeId = $rain > 0.02 ? Biome::TAIGA : Biome::ICE_PLAINS;
		}elseif($temp > 0.18 and $rain < -0.02){
			$biomeId = Biome::DESERT;
		}elseif($temp > 0.00 and $temp <= 0.18 and $rain > 0.02){
			$biomeId = Biome::BIRCH_FOREST;
		}elseif($rain > 0.02){
			$biomeId = Biome::FOREST;
		}else{
			$biomeId = Biome::PLAINS;
		}

		return [$height, $biomeId, $detail, $floor, $channel, $temp, $rain, $desertWeight];
	}

	public function generateChunk(int $chunkX, int $chunkZ) : void{
		$this->random->setSeed(0xdeadbeef ^ ($chunkX << 8) ^ $chunkZ ^ $this->level->getSeed());

		$chunk = $this->level->getChunk($chunkX, $chunkZ);
		$baseX = $chunkX << 4;
		$baseZ = $chunkZ << 4;

		// Pre-sample an 18x18 padded grid so slopes at chunk borders (0..15) are 100% seamless
		$grid = [];
		for($lx = -1; $lx <= 16; ++$lx){
			$wx = $baseX + $lx;
			for($lz = -1; $lz <= 16; ++$lz){
				$grid[$lx + 1][$lz + 1] = $this->sampleColumn($wx, $baseZ + $lz);
			}
		}

		for($x = 0; $x < 16; ++$x){
			$gx = $x + 1;
			for($z = 0; $z < 16; ++$z){
				$gz = $z + 1;

				$center = $grid[$gx][$gz];
				$hFloat = $center[0];
				$biomeId = $center[1];
				$detail = $center[2];
				$floor = $center[3];
				$temp = $center[5];
				$rain = $center[6];
				$desertWeight = $center[7];

				$surfaceY = (int) round($hFloat);
				$surfaceY = max(36, min(115, $surfaceY));

				// Smooth 2D Euclidean finite-difference gradient across seamless neighbor grid
				$dx = ($grid[$gx + 1][$gz][0] - $grid[$gx - 1][$gz][0]) * 0.5;
				$dz = ($grid[$gx][$gz + 1][0] - $grid[$gx][$gz - 1][0]) * 0.5;
				$slope = sqrt($dx * $dx + $dz * $dz);

				$chunk->setBiomeId($x, $z, $biomeId);

				// 1. Bedrock floor (organic uneven 0..4 bedrock)
				$bedrockTop = 1 + (($x * 13 + $z * 31 + $chunkX * 7 + $chunkZ * 11) & 3);
				if($bedrockTop > 4){
					$bedrockTop = 4;
				}
				for($y = 0; $y <= $bedrockTop; ++$y){
					$chunk->setBlockId($x, $y, $z, Block::BEDROCK);
				}

				// 2. Natural lithology: resolve top cover & subsurface without pixel checkerboard noise
				$topBlock = Block::GRASS;
				$topData = 0;
				$subBlock = Block::DIRT;
				$subData = 0;
				$coverDepth = 3;
				$snowCap = false;

				$snowThreshold = 97.5 + $detail * 4.5 - max(0.0, $rain) * 3.0;
				$beachTop = $this->waterHeight + 2.2 + $detail * 1.1;

				if($surfaceY < $this->waterHeight - 1){
					// Underwater ocean / lake / riverbeds: cohesive patches of sand, gravel, and clay
					$coverDepth = 3;
					$subBlock = Block::SANDSTONE;
					if($floor > 0.36){
						$topBlock = Block::CLAY_BLOCK;
						$subBlock = Block::CLAY_BLOCK;
					}elseif($slope > 1.35 or $floor < -0.24){
						$topBlock = Block::GRAVEL;
						$subBlock = Block::STONE;
					}else{
						$topBlock = Block::SAND;
						$subBlock = $biomeId === Biome::DESERT ? Block::SANDSTONE : Block::DIRT;
					}
				}elseif($slope >= 2.15 + $detail * 0.30){
					// Steep mountain crags & cliff walls: clean exposed natural stone (NO cobble noise!)
					$topBlock = Block::STONE;
					$subBlock = Block::STONE;
					$coverDepth = 0;
				}elseif($biomeId === Biome::DESERT or ($desertWeight > 0.58 and $slope < 1.75)){
					// True arid dune sand with thick underlying sandstone strata
					$topBlock = Block::SAND;
					$subBlock = Block::SANDSTONE;
					$coverDepth = 4;
				}elseif($surfaceY <= (int) round($beachTop) and $biomeId !== Biome::SWAMP){
					// Organic beaches & gentle riverbanks (rocky headlands keep grass/stone on steeper slopes!)
					if($slope < 1.10){
						$topBlock = Block::SAND;
						$subBlock = $floor > 0.40 ? Block::CLAY_BLOCK : Block::SANDSTONE;
						$coverDepth = 3;
					}elseif($slope >= 1.55){
						$topBlock = Block::GRAVEL;
						$subBlock = Block::STONE;
						$coverDepth = 2;
					}
				}elseif($surfaceY >= $snowThreshold and ($biomeId === Biome::MOUNTAINS or $biomeId === Biome::SMALL_MOUNTAINS or $temp < -0.20)){
					// Alpine summits: gentle slopes accumulate real snow; steeper ridges stay dark stone
					if($surfaceY >= $snowThreshold + 6.0 and $slope < 1.25){
						$topBlock = Block::SNOW_BLOCK;
						$subBlock = $slope < 0.75 ? Block::SNOW_BLOCK : Block::STONE;
						$coverDepth = 2;
					}elseif($biomeId === Biome::ICE_PLAINS){
						$topBlock = Block::GRASS;
						$snowCap = true;
					}elseif($slope >= 1.45){
						$topBlock = Block::GRAVEL;
						$subBlock = Block::STONE;
						$coverDepth = 1;
					}else{
						$topBlock = Block::GRASS;
						$snowCap = true;
					}
				}elseif($biomeId === Biome::ICE_PLAINS){
					$topBlock = Block::GRASS;
					$snowCap = $surfaceY >= $this->waterHeight;
				}elseif($biomeId === Biome::TAIGA){
					// Cohesive broad taiga podzol & coarse-dirt carpets (no micro salt-and-pepper)
					if($floor > 0.28 and $slope < 1.15){
						$topBlock = Block::PODZOL;
					}elseif($floor > 0.08 and $floor <= 0.22 and $slope < 1.25){
						$topBlock = Block::DIRT;
						$topData = 1; // Coarse dirt
					}
					if($temp < -0.46 and $surfaceY > 78 and $slope < 1.15){
						$snowCap = true;
					}
				}elseif($biomeId === Biome::FOREST or $biomeId === Biome::BIRCH_FOREST){
					if($floor > 0.34 and $slope < 1.10){
						$topBlock = Block::PODZOL;
					}elseif($floor > 0.14 and $slope < 1.15 and $detail > 0.15){
						$topBlock = Block::DIRT;
						$topData = 1; // Coarse dirt
					}
				}elseif($biomeId === Biome::SWAMP and $surfaceY <= $this->waterHeight + 1 and $floor > 0.22){
					$topBlock = Block::CLAY_BLOCK;
					$subBlock = Block::DIRT;
					$coverDepth = 2;
				}

				// 3. Write stone fill & surface cover
				$subTop = max($bedrockTop + 1, $surfaceY - $coverDepth);
				for($y = $bedrockTop + 1; $y < $subTop; ++$y){
					$chunk->setBlockId($x, $y, $z, Block::STONE);
				}

				for($y = $subTop; $y < $surfaceY; ++$y){
					$chunk->setBlock($x, $y, $z, $subBlock, $subData);
				}

				$chunk->setBlock($x, $surfaceY, $z, $topBlock, $topData);

				// 4. Fill water up to seaLevel & thin seasonal ice/snow layers cleanly
				if($surfaceY < $this->waterHeight){
					for($y = $surfaceY + 1; $y <= $this->waterHeight; ++$y){
						$chunk->setBlockId($x, $y, $z, Block::STILL_WATER);
					}
					if($biomeId === Biome::ICE_PLAINS and $temp < -0.34){
						$chunk->setBlockId($x, $this->waterHeight, $z, Block::ICE);
					}
				}elseif($snowCap and $surfaceY + 1 < 126){
					$chunk->setBlockId($x, $surfaceY + 1, $z, Block::SNOW_LAYER);
				}
			}
		}

		$chunk->convertChunkBiomeColorsFromBiomeIds();

		foreach($this->generationPopulators as $populator){
			$populator->populate($this->level, $chunkX, $chunkZ, $this->random);
		}
	}

	public function populateChunk(int $chunkX, int $chunkZ) : void{
		$this->random->setSeed(0xdeadbeef ^ ($chunkX << 8) ^ $chunkZ ^ $this->level->getSeed());

		// 1. Ores & Caves first, then biome vegetation, detail micro-features, and finally settlements
		$chunk = $this->level->getChunk($chunkX, $chunkZ);
		$biome = Biome::getBiome($chunk->getBiomeId(7, 7));

		$ranBiome = false;
		foreach($this->populators as $populator){
			if(!$ranBiome and $populator instanceof VanillaDetailPopulator){
				$biome->populateChunk($this->level, $chunkX, $chunkZ, $this->random);
				$ranBiome = true;
			}
			$populator->populate($this->level, $chunkX, $chunkZ, $this->random);
		}
		if(!$ranBiome){
			$biome->populateChunk($this->level, $chunkX, $chunkZ, $this->random);
		}
	}

	public function getSpawn() : Vector3{
		// Deterministic scan near world origin for dry, gentle ground above sea level
		for($r = 0; $r <= 192; $r += 16){
			$pts = $r === 0 ? [[0, 0]] : [[$r, 0], [-$r, 0], [0, $r], [0, -$r], [$r, $r], [-$r, $r]];
			foreach($pts as [$sx, $sz]){
				$col = $this->sampleColumn($sx, $sz);
				$y = (int) round($col[0]);
				$biomeId = $col[1];
				if($y > $this->waterHeight + 1 and $y <= 88 and $biomeId !== Biome::OCEAN and $biomeId !== Biome::RIVER){
					return new Vector3($sx + 0.5, $y + 1, $sz + 0.5);
				}
			}
		}
		return new Vector3(0.5, 68.0, 0.5);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
