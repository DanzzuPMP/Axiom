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
use pocketmine\level\generator\populator\CaveTypeCarver;
use pocketmine\level\generator\populator\OceanReef;
use pocketmine\level\generator\populator\Ore;
use pocketmine\level\generator\populator\Populator;
use pocketmine\level\generator\populator\RavineCarver;
use pocketmine\level\generator\populator\StructurePopulator;
use pocketmine\level\generator\populator\VanillaDetailPopulator;
use pocketmine\level\generator\populator\VillagePopulator;
use pocketmine\math\Vector3;
use pocketmine\utils\Random;
use function abs;
use function arsort;
use function cos;
use function floor;
use function is_array;
use function max;
use function min;
use function pow;
use function round;
use function sin;
use function sqrt;
use function tanh;

class Normal extends Generator{

	/** Soft plateau threshold where only rare extreme summit tips gently taper */
	private const MOUNTAIN_SOFT_START = 104.0;
	/** Hard upper asymptotic ceiling so peaks always stay buildable well below 128 in 0.15.10 */
	private const MOUNTAIN_SOFT_CEILING = 115.5;

	/** @var array<int, self> Thread-local lookup by world seed for deterministic cross-chunk populators */
	private static array $instancesBySeed = [];

	/** @var Populator[] */
	private $populators = [];
	/** @var int */
	private $waterHeight = 62;

	/** @var Populator[] */
	private $generationPopulators = [];

	/** @var Simplex */
	private $noiseContinent;
	/** @var Simplex */
	private $noiseCoast;
	/** @var Simplex */
	private $noiseErosion;
	/** @var Simplex */
	private $noiseRidge;
	/** @var Simplex */
	private $noiseCrag;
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

	/** @var array<string, mixed> */
	private array $structureConfig = [];
	/** @var string */
	private string $worldgenMode = "axiom";

	public function __construct(array $options = []){
		if(isset($options["axiomStructures"]) && is_array($options["axiomStructures"])){
			$this->structureConfig = $options["axiomStructures"];
		}
		if(isset($options["worldgenMode"]) && is_string($options["worldgenMode"])){
			$mode = strtolower(trim($options["worldgenMode"]));
			if($mode === "vanilla" || $mode === "axiom"){
				$this->worldgenMode = $mode;
			}
		}
	}

	public function getWorldgenMode() : string{
		return $this->worldgenMode;
	}

	/**
	 * @return array<string, mixed>
	 */
	public function getStructureConfig() : array{
		return $this->structureConfig;
	}

	public static function forSeed(int $seed) : ?self{
		return self::$instancesBySeed[$seed] ?? null;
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
		self::$instancesBySeed[$seed] = $this;

		// Large-scale domain warp for smooth, sweeping climate & geological borders
		$this->noiseWarpX = new Simplex(new Random($seed ^ 0x1A2B3C4D), 2, 0.45, 1 / 280);
		$this->noiseWarpZ = new Simplex(new Random($seed ^ 0x4D3C2B1A), 2, 0.45, 1 / 280);

		// Macro landforms: broad connected continents with sweeping bays & coastal variety
		$this->noiseContinent = new Simplex(new Random($seed ^ 0x1F2E3D4C), 4, 0.48, 1 / 1900);
		$this->noiseCoast     = new Simplex(new Random($seed ^ 0x6E5D4C3B), 3, 0.46, 1 / 540);
		$this->noiseErosion   = new Simplex(new Random($seed ^ 0x5A6B7C8D), 4, 0.46, 1 / 620);
		$this->noiseUplift    = new Simplex(new Random($seed ^ 0x2B4C6D8E), 3, 0.46, 1 / 680);
		$this->noiseRidge     = new Simplex(new Random($seed ^ 0x9E8D7C6B), 4, 0.50, 1 / 290);
		$this->noiseCrag      = new Simplex(new Random($seed ^ 0x7C6B5A49), 3, 0.48, 1 / 95);
		$this->noiseRiver     = new Simplex(new Random($seed ^ 0x3C4D5E6F), 3, 0.45, 1 / 640);

		// Macro climate: large, well-separated temperature & moisture regions
		$this->noiseTemperature = new Simplex(new Random($seed ^ 0x71625344), 3, 0.45, 1 / 1450);
		$this->noiseRainfall    = new Simplex(new Random($seed ^ 0x44352617), 3, 0.45, 1 / 1350);

		// Coherent local micro variation & surface floor patches (never fragments biomes)
		$this->noiseDetail = new Simplex(new Random($seed ^ 0x13572468), 3, 0.45, 1 / 82);
		$this->noiseFloor  = new Simplex(new Random($seed ^ 0x86427531), 2, 0.45, 1 / 42);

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

		if($this->worldgenMode === "axiom"){
			$this->populators[] = new RavineCarver();
			$this->populators[] = new CaveTypeCarver();
			$this->populators[] = new OceanReef();
		}

		$detail = new VanillaDetailPopulator();
		$this->populators[] = $detail;

		$structures = new StructurePopulator($this, $this->structureConfig);
		$this->populators[] = $structures;

		$village = new VillagePopulator($this, $this->structureConfig);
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
		return $start + $span * tanh(($h - $start) / ($span * 1.35));
	}

	/**
	 * Public deterministic terrain query used by cross-chunk structure & village populators.
	 *
	 * @return array{0:int,1:int} [surfaceY, biomeId]
	 */
	public function sampleSurfaceInfo(int $wx, int $wz) : array{
		$col = $this->sampleColumn($wx, $wz);
		return [(int) round($col[0]), $col[1]];
	}

	/**
	 * Evaluate column properties using either Axiom TerraForged or Vanilla-style generator.
	 *
	 * @return array{0:float,1:int,2:float,3:float,4:float,5:float,6:float,7:float}
	 *         [height, biomeId, detail, floorPatch, channelMask, temp, rain, desertWeight]
	 */
	private function sampleColumn(int $wx, int $wz) : array{
		if($this->worldgenMode === "vanilla"){
			return $this->sampleVanillaColumn($wx, $wz);
		}
		// Domain-warp coordinates for sweeping organic coastlines & biome curves
		$warpX = $this->noiseWarpX->noise2D($wx, $wz, true) * 26.0;
		$warpZ = $this->noiseWarpZ->noise2D($wx, $wz, true) * 26.0;
		$cwx = $wx + $warpX;
		$cwz = $wz + $warpZ;

		$lwx = $wx + $warpX * 0.60;
		$lwz = $wz + $warpZ * 0.60;

		// Broad connected continents (+0.125 bias yields ~70-75% contiguous land, ~25-30% ocean/bays)
		$rawContinent = $this->noiseContinent->noise2D($lwx, $lwz, true);
		$coastNoise   = $this->noiseCoast->noise2D($lwx, $lwz, true);
		$continent    = $rawContinent + 0.125 + $coastNoise * 0.14;

		$erosion   = $this->noiseErosion->noise2D($cwx, $cwz, true);
		$upliftRaw = $this->noiseUplift->noise2D($cwx, $cwz, true);
		$temp      = $this->noiseTemperature->noise2D($cwx, $cwz, true);
		$rain      = $this->noiseRainfall->noise2D($cwx, $cwz, true);
		$detail    = $this->noiseDetail->noise2D($wx, $wz, true);
		$floor     = $this->noiseFloor->noise2D($wx, $wz, true);

		// Multi-scale ridged skeleton: primary mountain spines + fine up-close crag spurs
		$ridgeRaw   = $this->noiseRidge->noise2D($wx + $warpX * 0.45, $wz + $warpZ * 0.45, true);
		$ridgeFold  = self::clamp(1.0 - abs($ridgeRaw), 0.0, 1.0);
		$ridgeShape = pow($ridgeFold, 1.35);

		$cragRaw    = $this->noiseCrag->noise2D($wx + $warpX * 0.20, $wz + $warpZ * 0.20, true);
		$cragFold   = self::clamp(1.0 - abs($cragRaw), 0.0, 1.0);
		$cragShape  = $cragFold * $cragFold;

		// Regional uplift distributed smoothly across continents (no centered ring artifact)
		$upliftMass = self::smoothstep(-0.14, 0.38, $upliftRaw + 0.08);
		$inlandMask = self::smoothstep(-0.08, 0.16, $continent);

		// Low erosion sharpens peaks; high erosion softens land into valleys & plains
		$ruggedness     = self::smoothstep(0.28, -0.24, $erosion);
		$hillWeight     = self::smoothstep(0.16, 0.56, $upliftMass * 0.72 + $ridgeShape * 0.28) * $inlandMask;
		$mountainWeight = self::smoothstep(0.42, 0.80, $upliftMass * (0.55 + 0.45 * $ruggedness))
			* self::smoothstep(0.02, 0.22, $continent);

		// Wetland factor: low coastal/inland humid temperate basins
		$swampWeight = self::smoothstep(0.02, 0.28, $rain)
			* self::smoothstep(-0.16, 0.12, $temp)
			* (1.0 - self::smoothstep(0.10, 0.38, $upliftMass))
			* self::smoothstep(-0.12, 0.02, $continent)
			* (1.0 - self::smoothstep(0.26, 0.56, $continent));

		// Desert dune factor: arid warm inland zones (strictly bounded so Temperate biomes separate Cold & Hot)
		$desertWeight = self::smoothstep(0.30, 0.48, $temp)
			* self::smoothstep(-0.02, -0.22, $rain)
			* $inlandMask;

		// 1. Deeper varied Ocean trenches & ridges -> coastal shelf -> rolling plains
		$deepShelf    = self::clamp($continent + 0.55, 0.0, 0.55);
		$trenchDip    = self::smoothstep(0.18, -0.35, $continent) * (0.5 + 0.5 * $ridgeShape) * 10.0;
		$oceanFloor   = 23.0 + $deepShelf * 32.0 - $trenchDip + $erosion * 4.5 + $detail * 2.2;
		$coastalShelf = 59.5 + ($continent + 0.09) * 18.0 + $erosion * 2.0 + $detail * 1.1;
		$plainsBase   = 64.4 + self::clamp($continent, 0.0, 0.8) * 5.2 + $erosion * 2.4 + $detail * 1.5;

		$landBlend  = self::smoothstep(-0.22, -0.06, $continent);
		$shoreBlend = self::smoothstep(-0.10, 0.08, $continent);
		$baseHeight = self::lerp($oceanFloor, $coastalShelf, $landBlend);
		$baseHeight = self::lerp($baseHeight, $plainsBase, $shoreBlend);

		// 2. Swamp basins (shallow pools & dry islands)
		if($swampWeight > 0.001){
			$swampPool  = 61.3 + $detail * 1.45 + $floor * 1.1;
			$baseHeight = self::lerp($baseHeight, $swampPool, $swampWeight * 0.84);
		}

		// 3. Diagonal desert dunes & arid sandstone mesas
		if($desertWeight > 0.001){
			$rotCoord   = ($wx * 0.71 + $wz * 0.70) * 0.045 + $erosion * 2.2 + $floor * 1.1;
			$duneWave   = sin($rotCoord) * 0.65 + cos($rotCoord * 0.43 + $detail) * 0.35;
			$duneHeight = 66.2 + $duneWave * 4.2 + max(0.0, $continent) * 3.5;
			$baseHeight = self::lerp($baseHeight, $duneHeight, $desertWeight * 0.76);
		}

		// 4. Rolling foothills with subtle geological strata benches
		$hillBoost  = $hillWeight * (6.0 + $ridgeShape * 9.5 + $cragShape * 3.0 + max(0.0, -$erosion) * 3.0);
		$hillHeight = $baseHeight + $hillBoost;

		// Subtle 4.5-block geological benching on mid-erosion foothills for crisp close-up shape
		if($hillWeight > 0.15 and $mountainWeight < 0.85){
			$stepSize = 4.5;
			$stepIdx  = floor($hillHeight / $stepSize);
			$frac     = ($hillHeight / $stepSize) - $stepIdx;
			$terraced = ($stepIdx + self::smoothstep(0.18, 0.82, $frac)) * $stepSize;
			$benchMix = 0.22 * $hillWeight * (1.0 - $mountainWeight * 0.5);
			$hillHeight = self::lerp($hillHeight, $terraced, $benchMix);
		}

		// 5. Mountain chains: sculpted crests + crag ridges + valleys without marshmallow flattening
		$peakPower      = 8.5 + $ridgeShape * 15.5 + $cragShape * 7.0 + $ruggedness * 4.0;
		$mountainHeight = $hillHeight + $mountainWeight * $peakPower;

		// 6. Continuous meandering rivers across continents (fade in deep ocean & high peaks)
		$riverVal         = abs($this->noiseRiver->noise2D($cwx * 0.92, $cwz * 0.92, true) + $detail * 0.012);
		$riverTerrainFade = $inlandMask * (1.0 - self::smoothstep(0.45, 0.78, $mountainWeight));
		$floodplain       = (1.0 - self::smoothstep(0.028, 0.092, $riverVal)) * $riverTerrainFade;
		$channel          = (1.0 - self::smoothstep(0.015, 0.036, $riverVal)) * $riverTerrainFade;

		$height = $mountainHeight;
		if($floodplain > 0.001){
			$bankTarget = min($height, 64.4 + $detail * 0.8);
			$height     = self::lerp($height, $bankTarget, $floodplain * 0.70);
		}
		if($channel > 0.001){
			$bedDepth = 55.2 + $detail * 1.25;
			$height   = self::lerp($height, min($height, $bedDepth), $channel * 0.96);
		}

		// Only rare extreme tips above 107 taper gently toward 115.5 so 0.15.10 Y<128 is always respected
		$height = self::softCap($height, self::MOUNTAIN_SOFT_START, self::MOUNTAIN_SOFT_CEILING);
		$height = self::clamp($height, 20.0, 115.5);

		// Climate-consistent cohesive balanced biome selection:
		// Temperate Plains/Forest/Birch Forest form a wide buffer band between Cold Ice Plains and Arid Desert.
		if($continent < -0.105){
			$biomeId = Biome::OCEAN;
		}elseif($channel > 0.56 and $height < 64.5){
			$biomeId = Biome::RIVER;
		}elseif($temp > 0.36 and $rain < -0.10){
			// Strictly arid hot interior regions become Desert (~8-12% of world instead of dominating land)
			$biomeId = Biome::DESERT;
		}elseif($temp < -0.38 and $rain < 0.14){
			// Frozen arctic regions never border Desert directly thanks to wide temperate zone (-0.38..+0.36)
			$biomeId = Biome::ICE_PLAINS;
		}elseif($mountainWeight > 0.98 and $height > 90.0){
			$biomeId = Biome::MOUNTAINS;
		}elseif($hillWeight > 0.99 and $upliftMass > 0.94 and $height > 82.0){
			$biomeId = Biome::SMALL_MOUNTAINS;
		}elseif($swampWeight > 0.22){
			$biomeId = Biome::SWAMP;
		}elseif($temp < -0.16 and $rain > -0.12){
			$biomeId = Biome::TAIGA;
		}elseif($rain > 0.14 and $temp <= 0.32){
			$biomeId = Biome::BIRCH_FOREST;
		}elseif($rain > -0.04 and $temp <= 0.34){
			$biomeId = Biome::FOREST;
		}else{
			$biomeId = Biome::PLAINS;
		}

		return [$height, $biomeId, $detail, $floor, $channel, $temp, $rain, $desertWeight, $continent];
	}

	/**
	 * Classic Vanilla-style Overworld column evaluation (gentle rolling terrain, broader plains/forests, classic hills).
	 *
	 * @return array{0:float,1:int,2:float,3:float,4:float,5:float,6:float,7:float,8:float}
	 */
	private function sampleVanillaColumn(int $wx, int $wz) : array{
		$continent = $this->noiseContinent->noise2D($wx * 0.85, $wz * 0.85, true) + 0.16 + $this->noiseCoast->noise2D($wx, $wz, true) * 0.12;
		$erosion   = $this->noiseErosion->noise2D($wx, $wz, true);
		$uplift    = $this->noiseUplift->noise2D($wx, $wz, true);
		$temp      = $this->noiseTemperature->noise2D($wx, $wz, true);
		$rain      = $this->noiseRainfall->noise2D($wx, $wz, true);
		$detail    = $this->noiseDetail->noise2D($wx, $wz, true);
		$floor     = $this->noiseFloor->noise2D($wx, $wz, true);

		$riverVal  = abs($this->noiseRiver->noise2D($wx * 0.9, $wz * 0.9, true) + $detail * 0.01);
		$inland    = self::smoothstep(-0.08, 0.16, $continent);
		$channel   = (1.0 - self::smoothstep(0.015, 0.038, $riverVal)) * $inland;

		if($continent < -0.11){
			$height = 24.0 + self::clamp($continent + 0.55, 0.0, 0.5) * 34.0 + $erosion * 4.0 + $detail * 2.0;
			$biomeId = Biome::OCEAN;
			return [$height, $biomeId, $detail, $floor, $channel, $temp, $rain, 0.0, $continent];
		}

		$hillFactor = self::smoothstep(0.18, 0.62, $uplift + 0.08) * $inland;
		$mountainFactor = self::smoothstep(0.52, 0.85, $uplift - $erosion * 0.35) * $inland;

		// Classic vanilla surface heights (64..70 flatplains/forests, 72..86 hills, 84..104 extreme hills)
		$height = 64.5 + $continent * 4.5 + $detail * 2.2 + $floor * 1.1;
		$height += $hillFactor * (9.0 + $detail * 2.8);
		$height += $mountainFactor * (19.0 + abs($this->noiseRidge->noise2D($wx, $wz, true)) * 12.0);

		if($channel > 0.001){
			$height = self::lerp($height, 56.0 + $detail * 1.1, $channel * 0.94);
		}
		$height = self::clamp($height, 22.0, 108.0);

		$desertWeight = ($temp > 0.36 && $rain < -0.10) ? 1.0 : 0.0;
		if($channel > 0.54 and $height < 64.0){
			$biomeId = Biome::RIVER;
		}elseif($temp > 0.36 and $rain < -0.10){
			$biomeId = Biome::DESERT;
		}elseif($temp < -0.34 and $rain < 0.18){
			$biomeId = Biome::ICE_PLAINS;
		}elseif($mountainFactor > 0.34){
			$biomeId = Biome::MOUNTAINS;
		}elseif($hillFactor > 0.52){
			$biomeId = Biome::SMALL_MOUNTAINS;
		}elseif($rain > 0.16 and $temp > -0.10 and $uplift < 0.15){
			$biomeId = Biome::SWAMP;
		}elseif($temp < -0.08 and $rain > -0.15){
			$biomeId = Biome::TAIGA;
		}elseif($rain > 0.12 and $temp <= 0.28){
			$biomeId = Biome::BIRCH_FOREST;
		}elseif($rain > -0.02 and $temp <= 0.34){
			$biomeId = Biome::FOREST;
		}else{
			$biomeId = Biome::PLAINS;
		}

		return [$height, $biomeId, $detail, $floor, $channel, $temp, $rain, $desertWeight, $continent];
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

				$center       = $grid[$gx][$gz];
				$hFloat       = $center[0];
				$biomeId      = $center[1];
				$detail       = $center[2];
				$floor        = $center[3];
				$channel      = $center[4];
				$temp         = $center[5];
				$rain         = $center[6];
				$desertWeight = $center[7];
				$continentVal = $center[8] ?? 0.0;

				$surfaceY = (int) round($hFloat);
				$surfaceY = max(20, min(115, $surfaceY));

				// Smooth 2D finite-difference gradient across seamless neighbor grid
				$dx    = ($grid[$gx + 1][$gz][0] - $grid[$gx - 1][$gz][0]) * 0.5;
				$dz    = ($grid[$gx][$gz + 1][0] - $grid[$gx][$gz - 1][0]) * 0.5;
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

				// 2. Natural lithology & geological strata (coherent, never salt-and-pepper noise)
				$topBlock   = Block::GRASS;
				$topData    = 0;
				$subBlock   = Block::DIRT;
				$subData    = 0;
				$coverDepth = 3;
				$snowCap    = false;

				$snowThreshold = 95.0 + $detail * 4.0 - max(0.0, $rain) * 2.5;
				$beachTop      = $this->waterHeight + 1.1 + $detail * 0.7;
				$isCoastalBand = ($continentVal < 0.03 || $channel > 0.25);

				if($surfaceY < $this->waterHeight - 1){
					// Varied deep ocean / lake / riverbeds: gravel trenches, clay basins, smooth stone shelves, sand bars
					$coverDepth = 3;
					$subBlock   = Block::SANDSTONE;
					if($surfaceY < 34 && $slope > 0.95){
						$topBlock = Block::STONE;
						$topData  = ($floor > 0.15) ? Stone::ANDESITE : 0;
						$subBlock = Block::STONE;
						$coverDepth = 1;
					}elseif($floor > 0.34){
						$topBlock = Block::CLAY_BLOCK;
						$subBlock = Block::CLAY_BLOCK;
					}elseif($slope > 1.20 or $floor < -0.18){
						$topBlock = Block::GRAVEL;
						$subBlock = Block::STONE;
					}elseif($surfaceY < 42 && $detail < -0.20){
						$topBlock = Block::DIRT;
						$subBlock = Block::STONE;
					}else{
						$topBlock = Block::SAND;
						$subBlock = $biomeId === Biome::DESERT ? Block::SANDSTONE : Block::DIRT;
					}
				}elseif($biomeId === Biome::DESERT){
					// Desert dunes with exposed sandstone strata on steep canyon/mesa slopes
					if($slope >= 1.65){
						$topBlock   = Block::SANDSTONE;
						$topData    = ($surfaceY % 5 === 0) ? 2 : 0;
						$subBlock   = Block::SANDSTONE;
						$coverDepth = 3;
					}else{
						$topBlock   = Block::SAND;
						$subBlock   = Block::SANDSTONE;
						$coverDepth = 4;
					}
				}elseif($slope >= ($this->worldgenMode === "vanilla" ? 2.55 : 2.05) + $detail * 0.25){
					// Steep mountain crags & cliff walls: layered stone + subtle andesite strata
					$strataBand = ($surfaceY + (int) round($floor * 3.0)) % 9;
					$topBlock   = Block::STONE;
					$topData    = ($strataBand === 0 or $strataBand === 4) ? Stone::ANDESITE : 0;
					$subBlock   = Block::STONE;
					$coverDepth = 0;
				}elseif($isCoastalBand and $surfaceY <= (int) round($beachTop) and $biomeId !== Biome::SWAMP and $biomeId !== Biome::ICE_PLAINS){
					// Sand strictly along true shorelines & riverbanks (never turns inland Plains green meadows into sand)
					if($slope < 1.05){
						$topBlock   = Block::SAND;
						$subBlock   = $floor > 0.40 ? Block::CLAY_BLOCK : Block::SANDSTONE;
						$coverDepth = 3;
					}elseif($slope >= 1.45){
						$topBlock   = Block::GRAVEL;
						$subBlock   = Block::STONE;
						$coverDepth = 2;
					}
				}elseif($biomeId === Biome::ICE_PLAINS){
					// Snowy plains & frozen highlands: clean snow cover, deeper snowdrifts on hills
					if($surfaceY >= 90 and $slope < 1.35){
						$topBlock   = Block::SNOW_BLOCK;
						$subBlock   = $slope < 0.85 ? Block::SNOW_BLOCK : Block::STONE;
						$coverDepth = 2;
					}elseif($slope >= 1.50){
						$topBlock   = Block::GRAVEL;
						$subBlock   = Block::STONE;
						$coverDepth = 1;
					}else{
						$topBlock = Block::GRASS;
						$snowCap  = $surfaceY >= $this->waterHeight;
					}
				}elseif($surfaceY >= $snowThreshold and ($biomeId === Biome::MOUNTAINS or $biomeId === Biome::SMALL_MOUNTAINS)){
					// Alpine summits: gentle shoulders accumulate snow; steeper faces show talus/stone
					if($surfaceY >= $snowThreshold + 5.5 and $slope < 1.30){
						$topBlock   = Block::SNOW_BLOCK;
						$subBlock   = $slope < 0.80 ? Block::SNOW_BLOCK : Block::STONE;
						$coverDepth = 2;
					}elseif($slope >= 1.48){
						$topBlock   = Block::GRAVEL;
						$subBlock   = Block::STONE;
						$coverDepth = 1;
					}else{
						$topBlock = Block::GRASS;
						$snowCap  = true;
					}
				}elseif(($biomeId === Biome::MOUNTAINS or $biomeId === Biome::SMALL_MOUNTAINS) and $slope >= 1.55){
					// Mountain scree / talus aprons below cliff bands
					$topBlock   = $floor > 0.10 ? Block::GRAVEL : Block::STONE;
					$topData    = ($topBlock === Block::STONE and $floor < -0.15) ? Stone::ANDESITE : 0;
					$subBlock   = Block::STONE;
					$coverDepth = 1;
				}elseif($biomeId === Biome::TAIGA){
					// Cohesive broad taiga podzol & coarse-dirt carpets
					if($floor > 0.24 and $slope < 1.20){
						$topBlock = Block::PODZOL;
					}elseif($floor > 0.06 and $floor <= 0.20 and $slope < 1.25){
						$topBlock = Block::DIRT;
						$topData  = 1; // Coarse dirt
					}
					if($temp < -0.20 and $surfaceY > 82 and $slope < 1.20){
						$snowCap = true;
					}
				}elseif($biomeId === Biome::FOREST or $biomeId === Biome::BIRCH_FOREST){
					if($floor > 0.34 and $slope < 1.10){
						$topBlock = Block::PODZOL;
					}elseif($floor > 0.14 and $slope < 1.15 and $detail > 0.15){
						$topBlock = Block::DIRT;
						$topData  = 1; // Coarse dirt
					}
				}elseif($biomeId === Biome::SWAMP and $surfaceY <= $this->waterHeight + 1 and $floor > 0.20){
					$topBlock   = Block::CLAY_BLOCK;
					$subBlock   = Block::DIRT;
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

				// 4. Fill water up to seaLevel & seasonal ice/snow layers
				if($surfaceY < $this->waterHeight){
					for($y = $surfaceY + 1; $y <= $this->waterHeight; ++$y){
						$chunk->setBlockId($x, $y, $z, Block::STILL_WATER);
					}
					if($biomeId === Biome::ICE_PLAINS){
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

		$chunk = $this->level->getChunk($chunkX, $chunkZ);

		// Count columns per biome in this chunk so border chunks never mix or drop biome flora
		$biomeCounts = [];
		for($x = 0; $x < 16; ++$x){
			for($z = 0; $z < 16; ++$z){
				$bid = $chunk->getBiomeId($x, $z);
				$biomeCounts[$bid] = ($biomeCounts[$bid] ?? 0) + 1;
			}
		}
		arsort($biomeCounts);

		$ranBiomes = false;
		foreach($this->populators as $populator){
			if(!$ranBiomes and $populator instanceof VanillaDetailPopulator){
				foreach($biomeCounts as $bid => $colCount){
					if($colCount >= 8){
						Biome::getBiome($bid)->populateChunk($this->level, $chunkX, $chunkZ, $this->random);
					}
				}
				$ranBiomes = true;
			}
			$populator->populate($this->level, $chunkX, $chunkZ, $this->random);
		}
		if(!$ranBiomes){
			foreach($biomeCounts as $bid => $colCount){
				if($colCount >= 8){
					Biome::getBiome($bid)->populateChunk($this->level, $chunkX, $chunkZ, $this->random);
				}
			}
		}
	}

	public function getSpawn() : Vector3{
		// Locate a broad, dry continental spawn (avoid oceans, rivers, tiny islands, and sheer cliffs)
		$bestScore = -999999.0;
		$bestPos = null;
		for($r = 0; $r <= 2048; $r += 32){
			$pts = $r === 0 ? [[0, 0]] : [[$r, 0], [-$r, 0], [0, $r], [0, -$r], [$r, $r], [-$r, $r], [$r, -$r], [-$r, -$r]];
			foreach($pts as [$sx, $sz]){
				$col     = $this->sampleColumn($sx, $sz);
				$y       = (int) round($col[0]);
				$biomeId = $col[1];
				if($y <= $this->waterHeight + 2 or $y > 84 or $biomeId === Biome::OCEAN or $biomeId === Biome::RIVER){
					continue;
				}
				$dryCount = 0;
				$oceanHit = false;
				$minY = $y;
				$maxY = $y;
				foreach([[24, 0], [-24, 0], [0, 24], [0, -24], [48, 48], [-48, 48], [48, -48], [-48, -48]] as [$ox, $oz]){
					$nc = $this->sampleColumn($sx + $ox, $sz + $oz);
					$ny = (int) round($nc[0]);
					$nb = $nc[1];
					if($nb === Biome::OCEAN){
						$oceanHit = true;
						break;
					}
					if($ny > $this->waterHeight){
						$dryCount++;
					}
					if($ny < $minY) $minY = $ny;
					if($ny > $maxY) $maxY = $ny;
				}
				if($oceanHit or $dryCount < 7){
					continue;
				}
				$flatness = $maxY - $minY;
				$biomeBonus = ($biomeId === Biome::PLAINS || $biomeId === Biome::FOREST || $biomeId === Biome::BIRCH_FOREST || $biomeId === Biome::TAIGA) ? 18.0 : 0.0;
				$score = $dryCount * 10.0 + $biomeBonus - $flatness * 1.5 - ($r * 0.01);
				if($score > $bestScore){
					$bestScore = $score;
					$bestPos = new Vector3($sx + 0.5, $y + 1, $sz + 0.5);
				}
				if($dryCount === 8 and $flatness <= 7 and $biomeBonus > 0){
					return $bestPos;
				}
			}
		}
		if($bestPos !== null){
			return $bestPos;
		}
		return new Vector3(0.5, 68.0, 0.5);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
