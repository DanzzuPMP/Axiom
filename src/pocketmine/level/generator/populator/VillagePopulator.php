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
use pocketmine\nbt\BigEndianNBTStream;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\utils\Random;
use function abs;
use function array_keys;
use function atan2;
use function cos;
use function count;
use function file_exists;
use function file_get_contents;
use function floor;
use function is_array;
use function max;
use function min;
use function round;
use function sin;
use function sqrt;
use function str_replace;
use function strpos;

/**
 * Places well-spaced vanilla villages aligned organically to calm terrain with
 * center-facing rotations, flush foundations, desert stone variants, and meandering paths.
 */
class VillagePopulator extends Populator{

	/** Default village grid spacing in chunks (28x28 chunks = 448x448 blocks) */
	private const DEFAULT_REGION_CHUNKS = 28;

	/** @var array<string, array{size: array<int,int>, blocks: array<int, array<int,mixed>>, doorDir: int}> */
	private static $structures = [];
	/** @var bool */
	private static $loaded = false;

	/** @var ChunkManager */
	private $level;

	private ?Normal $generator;
	/** @var array<string, mixed> */
	private array $config;
	/** @var array<string, mixed> */
	private static array $villageCache = [];

	/**
	 * @param array<string, mixed> $config
	 */
	public function __construct(?Normal $generator = null, array $config = []){
		$this->generator = $generator;
		$this->config = $config;
	}

	private function resolveGenerator(int $seed) : ?Normal{
		return $this->generator ?? Normal::forSeed($seed);
	}

	/**
	 * @param array<string, mixed> $config
	 * @return array{0:bool,1:int,2:int} [enabled, region, chance]
	 */
	private static function villageRule(array $config) : array{
		if(isset($config["enabled"]) && !$config["enabled"]){
			return [false, self::DEFAULT_REGION_CHUNKS, 0];
		}
		$v = $config["village"] ?? [];
		$enabled = (bool) ($v["enabled"] ?? true);
		$region = max(12, min(64, (int) ($v["region"] ?? self::DEFAULT_REGION_CHUNKS)));
		$chance = max(0, min(100, (int) ($v["chance"] ?? 85)));
		return [$enabled && $chance > 0, $region, $chance];
	}

	/**
	 * Resolves the winning [hash, centerChunkX, centerChunkZ, centerBiome, wellGroundY] for a village region.
	 *
	 * @param array<string, mixed> $config
	 * @return array{0:int,1:int,2:int,3:int,4:int}|null
	 */
	private static function resolveVillageRegionCenter(int $rx, int $rz, int $seed, array $config, ?Normal $gen = null) : ?array{
		[$enabled, $region, $chance] = self::villageRule($config);
		if(!$enabled){
			return null;
		}
		$h = self::regionHash($rx, $rz, $seed);
		if((abs($h >> 18) % 100) >= $chance){
			return null;
		}
		$avoidBorders = (bool) ($config["avoid-biome-borders"] ?? true);
		$margin = min(5, max(2, (int) ($region / 5)));
		$span = max(1, $region - $margin * 2);

		if($gen === null){
			$cx = $rx * $region + $margin + (abs($h) % $span);
			$cz = $rz * $region + $margin + (abs($h >> 9) % $span);
			return [$h, $cx, $cz, -1, -1];
		}

		$cacheKey = "$seed:$region:$chance:" . ($avoidBorders ? 1 : 0) . ":$rx:$rz";
		if(isset(self::$villageCache[$cacheKey])){
			$cached = self::$villageCache[$cacheKey];
			return is_array($cached) ? $cached : null;
		}

		$winner = null;
		for($p = 0; $p < 12; ++$p){
			$ph = $p === 0 ? $h : self::regionHash($rx + $p * 19, $rz - $p * 29, $seed ^ ($p * 0x51F2A3));
			$cx = $rx * $region + $margin + (abs($ph) % $span);
			$cz = $rz * $region + $margin + (abs($ph >> 9) % $span);
			$wx = ($cx << 4) + 5;
			$wz = ($cz << 4) + 5;

			[$cy, $cb] = $gen->sampleSurfaceInfo($wx + 3, $wz + 3);
			if(
				$cb !== Biome::PLAINS &&
				$cb !== Biome::DESERT &&
				$cb !== Biome::BIRCH_FOREST &&
				$cb !== Biome::TAIGA &&
				$cb !== Biome::ICE_PLAINS
			){
				continue;
			}
			if($cy < 63 || $cy > 86){
				continue;
			}

			// Measure 6x6 well plaza span
			$minY = 255;
			$maxY = 0;
			$ok = true;
			foreach([[$wx, $wz], [$wx + 5, $wz], [$wx, $wz + 5], [$wx + 5, $wz + 5], [$wx + 3, $wz + 3]] as [$px, $pz]){
				[$py, $pb] = $gen->sampleSurfaceInfo($px, $pz);
				if($py < 63 || $py > 86 || $pb === Biome::OCEAN || $pb === Biome::RIVER){
					$ok = false;
					break;
				}
				if($py < $minY) $minY = $py;
				if($py > $maxY) $maxY = $py;
			}
			if(!$ok || ($maxY - $minY) > 2){
				continue;
			}

			$isDesert = $cb === Biome::DESERT;
			if($avoidBorders){
				$borderBad = false;
				foreach([
					[-12, 0], [12, 0], [0, -12], [0, 12],
					[-18, -10], [18, -10], [-18, 10], [18, 10],
					[-10, -18], [10, -18], [-10, 18], [10, 18]
				] as [$oxOff, $ozOff]){
					[$ry, $rb] = $gen->sampleSurfaceInfo($wx + 3 + $oxOff, $wz + 3 + $ozOff);
					if($ry < 63 || $rb === Biome::OCEAN || $rb === Biome::RIVER || $rb === Biome::SWAMP){
						$borderBad = true;
						break;
					}
					if(($isDesert && $rb !== Biome::DESERT) || (!$isDesert && $rb === Biome::DESERT)){
						$borderBad = true;
						break;
					}
				}
				if($borderBad){
					continue;
				}
			}

			$winner = [$ph, $cx, $cz, $cb, $minY];
			break;
		}

		if(count(self::$villageCache) > 512){
			self::$villageCache = [];
		}
		self::$villageCache[$cacheKey] = $winner ?? false;
		return $winner;
	}

	/**
	 * @param array<string, mixed> $config
	 */
	public static function hasVillageInRegion(int $chunkX, int $chunkZ, int $seed, array $config = [], int $excludeRadiusChunks = 8) : bool{
		[, $region] = self::villageRule($config);
		$rx = self::floorDiv($chunkX, $region);
		$rz = self::floorDiv($chunkZ, $region);
		for($dx = -1; $dx <= 1; ++$dx){
			for($dz = -1; $dz <= 1; ++$dz){
				$resolved = self::resolveVillageRegionCenter($rx + $dx, $rz + $dz, $seed, $config, Normal::forSeed($seed));
				if($resolved !== null && abs($chunkX - $resolved[1]) <= $excludeRadiusChunks && abs($chunkZ - $resolved[2]) <= $excludeRadiusChunks){
					return true;
				}
			}
		}
		return false;
	}

	private function setBlock(int $x, int $y, int $z, int $id, int $data = 0) : void{
		$this->level->setBlockIdAt($x, $y, $z, $id);
		$this->level->setBlockDataAt($x, $y, $z, $data);
	}

	public static function loadStructures() : void{
		if(self::$loaded){
			return;
		}
		self::$loaded = true;

		$dir = \pocketmine\RESOURCE_PATH . "vanilla/structures/village/";
		if(!is_dir($dir)){
			return;
		}

		$files = [
			"well", "blacksmith", "butcher shop", "church", "library",
			"streetlight", "tier 1 farm", "tier 2 farm",
			"tier 1 house", "tier 2 house", "tier 3 house", "tier 4 house", "tier 5 house"
		];

		$nbt = new BigEndianNBTStream();
		foreach($files as $name){
			$path = $dir . $name . ".nbt";
			if(!file_exists($path)){
				continue;
			}
			$raw = @file_get_contents($path);
			if($raw === false){
				continue;
			}
			$root = $nbt->readCompressed($raw);
			if(!($root instanceof CompoundTag)){
				continue;
			}

			$size = $root->getListTag("size")->getAllValues();
			$paletteRaw = $root->getListTag("palette");
			$palette = [];
			$doorDir = 2; // Default front = South (+Z)

			foreach($paletteRaw as $idx => $entry){
				if(!($entry instanceof CompoundTag)){
					continue;
				}
				$blockName = $entry->getString("Name", "minecraft:air");
				$props = [];
				if($entry->hasTag("Properties")){
					$propTag = $entry->getCompoundTag("Properties");
					foreach($propTag as $k => $v){
						$props[$k] = (string) $v->getValue();
					}
				}
				$mapped = self::mapPaletteBlock($blockName, $props);
				$palette[$idx] = $mapped;

				if($blockName === "minecraft:wooden_door" and ($props["half"] ?? "lower") === "lower" and isset($props["facing"])){
					// Mojang lower-door "facing" points inward; outward doorway is opposite (+2 mod 4)
					$doorDir = (self::facingStringToIndex($props["facing"]) + 2) & 3;
				}
			}

			$frontOverrides = [
				"blacksmith" => 3,
				"butcher shop" => 1,
				"church" => 0,
				"library" => 3,
				"tier 1 house" => 1,
				"tier 2 house" => 1,
				"tier 3 house" => 2,
				"tier 4 house" => 1,
				"tier 5 house" => 3,
				"tier 1 farm" => 2,
				"tier 2 farm" => 2,
			];
			if(isset($frontOverrides[$name])){
				$doorDir = $frontOverrides[$name];
			}

			$blocks = [];
			$blocksList = $root->getListTag("blocks");
			foreach($blocksList as $b){
				if(!($b instanceof CompoundTag)){
					continue;
				}
				$pos = $b->getListTag("pos")->getAllValues();
				$state = $b->getInt("state", 0);
				if(!isset($palette[$state])){
					continue;
				}
				[$id, $meta, $rotType] = $palette[$state];
				$blocks[] = [(int) $pos[0], (int) $pos[1], (int) $pos[2], $id, $meta, $rotType];
			}

			self::$structures[$name] = [
				"size" => [(int) $size[0], (int) $size[1], (int) $size[2]],
				"blocks" => $blocks,
				"doorDir" => $doorDir
			];
		}
	}

	/**
	 * Map facing string to cardinal index: 0=North(-Z), 1=East(+X), 2=South(+Z), 3=West(-X).
	 */
	private static function facingStringToIndex(string $facing) : int{
		switch($facing){
			case "east": return 1;
			case "south": return 2;
			case "west": return 3;
			default: return 0; // north
		}
	}

	/**
	 * Convert Minecraft modern structure palette names into MCPE 0.15.10 block ID, metadata, and rotation kind.
	 *
	 * @return array{0:int, 1:int, 2:string} [id, meta, rotKind]
	 */
	private static function mapPaletteBlock(string $name, array $props) : array{
		$short = str_replace("minecraft:", "", $name);

		switch($short){
			case "air": return [Block::AIR, 0, "none"];
			case "cobblestone": return [Block::COBBLESTONE, 0, "none"];
			case "grass": return [Block::GRASS, 0, "none"];
			case "dirt":
				return [Block::DIRT, ($props["variant"] ?? "") === "coarse_dirt" ? 1 : 0, "none"];
			case "planks":
				return [Block::PLANKS, self::woodVariantMeta($props["variant"] ?? "oak"), "none"];
			case "log":
				$wood = self::woodVariantMeta($props["variant"] ?? "oak");
				$axis = $props["axis"] ?? "y";
				if($axis === "x"){
					$wood |= 4;
				}elseif($axis === "z"){
					$wood |= 8;
				}
				return [Block::LOG, $wood, "log"];
			case "farmland":
				return [Block::FARMLAND, min(7, (int) ($props["moisture"] ?? 4)), "none"];
			case "water":
				return [Block::STILL_WATER, 0, "none"];
			case "lava":
				return [Block::STILL_LAVA, 0, "none"];
			case "glass_pane":
				return [Block::GLASS_PANE, 0, "none"];
			case "fence":
				return [Block::FENCE, 0, "none"];
			case "bookshelf":
				return [Block::BOOKSHELF, 0, "none"];
			case "crafting_table":
				return [Block::CRAFTING_TABLE, 0, "none"];
			case "iron_bars":
				return [Block::IRON_BARS, 0, "none"];
			case "wooden_pressure_plate":
				return [Block::WOODEN_PRESSURE_PLATE, 0, "none"];
			case "wool":
				return [Block::WOOL, self::woolColorMeta($props["color"] ?? "white"), "none"];
			case "stone_slab":
				$meta = self::slabVariantMeta($props["variant"] ?? "stone");
				if(($props["half"] ?? "bottom") === "top"){
					$meta |= 8;
				}
				return [Block::STONE_SLAB, $meta, "none"];
			case "double_stone_slab":
				return [Block::DOUBLE_STONE_SLAB, self::slabVariantMeta($props["variant"] ?? "stone"), "none"];
			case "oak_stairs":
			case "stone_stairs":
				$id = $short === "oak_stairs" ? Block::WOODEN_STAIRS : Block::COBBLESTONE_STAIRS;
				$facing = $props["facing"] ?? "north";
				$meta = self::stairsFacingMeta($facing);
				if(($props["half"] ?? "bottom") === "top"){
					$meta |= 4;
				}
				return [$id, $meta, "stairs"];
			case "torch":
				return [Block::TORCH, self::torchFacingMeta($props["facing"] ?? "up"), "torch"];
			case "chest":
				return [Block::CHEST, self::horizontalBlockMeta($props["facing"] ?? "north"), "horiz"];
			case "furnace":
				return [Block::FURNACE, self::horizontalBlockMeta($props["facing"] ?? "north"), "horiz"];
			case "ladder":
				return [Block::LADDER, self::horizontalBlockMeta($props["facing"] ?? "north"), "horiz"];
			case "wooden_door":
				$upper = ($props["half"] ?? "lower") === "upper";
				if($upper){
					$meta = 8 | (($props["hinge"] ?? "left") === "right" ? 1 : 0);
					return [Block::WOODEN_DOOR_BLOCK, $meta, "door_upper"];
				}
				return [Block::WOODEN_DOOR_BLOCK, self::doorLowerFacingMeta($props["facing"] ?? "north"), "door_lower"];
			default:
				return [Block::AIR, 0, "none"];
		}
	}

	private static function woodVariantMeta(string $variant) : int{
		switch($variant){
			case "spruce": return 1;
			case "birch": return 2;
			case "jungle": return 3;
			default: return 0;
		}
	}

	private static function woolColorMeta(string $color) : int{
		switch($color){
			case "black": return 15;
			case "red": return 14;
			case "brown": return 12;
			case "blue": return 11;
			case "yellow": return 4;
			default: return 0;
		}
	}

	private static function slabVariantMeta(string $variant) : int{
		switch($variant){
			case "sandstone": return 1;
			case "wood_old": return 2;
			case "cobblestone": return 3;
			case "brick": return 4;
			case "stone_brick": return 5;
			default: return 0;
		}
	}

	private static function stairsFacingMeta(string $facing) : int{
		switch($facing){
			case "east": return 0;
			case "west": return 1;
			case "south": return 2;
			default: return 3; // north
		}
	}

	private static function torchFacingMeta(string $facing) : int{
		switch($facing){
			case "east": return 1;
			case "west": return 2;
			case "south": return 3;
			case "north": return 4;
			default: return 5; // up
		}
	}

	private static function horizontalBlockMeta(string $facing) : int{
		switch($facing){
			case "south": return 3;
			case "west": return 4;
			case "east": return 5;
			default: return 2; // north
		}
	}

	private static function doorLowerFacingMeta(string $facing) : int{
		switch($facing){
			case "east": return 0;
			case "south": return 1;
			case "west": return 2;
			default: return 3; // north
		}
	}

	/**
	 * Rotate block metadata clockwise 90 degrees around Y-axis ($rot = 0..3).
	 */
	private static function rotateMeta(int $meta, string $rotKind, int $rot) : int{
		$r = $rot & 3;
		if($r === 0 or $rotKind === "none" or $rotKind === "door_upper"){
			return $meta;
		}

		if($rotKind === "log"){
			$axis = $meta & 12;
			if(($r & 1) === 1){
				if($axis === 4){
					return ($meta & 3) | 8;
				}elseif($axis === 8){
					return ($meta & 3) | 4;
				}
			}
			return $meta;
		}

		if($rotKind === "stairs"){
			$upsideDown = $meta & 4;
			// MCPE stairs dir bits: 0=E, 1=W, 2=S, 3=N -> CW map: E(0)->S(2)->W(1)->N(3)->E(0)
			$map = [0 => 2, 2 => 1, 1 => 3, 3 => 0];
			$dir = $meta & 3;
			for($i = 0; $i < $r; ++$i){
				$dir = $map[$dir];
			}
			return $dir | $upsideDown;
		}

		if($rotKind === "torch"){
			if($meta === 5 or $meta === 0){
				return $meta;
			}
			// 1=E, 2=W, 3=S, 4=N -> CW: E(1)->S(3)->W(2)->N(4)->E(1)
			$map = [1 => 3, 3 => 2, 2 => 4, 4 => 1];
			$dir = $meta;
			for($i = 0; $i < $r; ++$i){
				$dir = $map[$dir] ?? $dir;
			}
			return $dir;
		}

		if($rotKind === "horiz"){
			// 2=N, 3=S, 4=W, 5=E -> CW: N(2)->E(5)->S(3)->W(4)->N(2)
			$map = [2 => 5, 5 => 3, 3 => 4, 4 => 2];
			$dir = $meta;
			for($i = 0; $i < $r; ++$i){
				$dir = $map[$dir] ?? $dir;
			}
			return $dir;
		}

		if($rotKind === "door_lower"){
			// 0=E, 1=S, 2=W, 3=N -> CW increment mod 4!
			return (($meta & 3) + $r) & 3;
		}

		return $meta;
	}

	private static function floorDiv(int $a, int $b) : int{
		return (int) floor($a / $b);
	}

	private static function regionHash(int $rx, int $rz, int $seed) : int{
		$h = (($rx * 374761393) + ($rz * 668265263) + ($seed & 0xffffffff)) & 0x7fffffff;
		$h = (($h ^ ($h >> 13)) * 1274126177) & 0x7fffffff;
		return ($h ^ ($h >> 16)) & 0x7fffffff;
	}

	public function populate(ChunkManager $level, int $chunkX, int $chunkZ, Random $random) : void{
		self::loadStructures();
		if(!isset(self::$structures["well"])){
			return;
		}

		[$enabled, $region, $chance] = self::villageRule($this->config);
		if(!$enabled){
			return;
		}

		$this->level = $level;
		$seed = $level->getSeed();
		$gen = $this->resolveGenerator($seed);

		$rx = self::floorDiv($chunkX, $region);
		$rz = self::floorDiv($chunkZ, $region);
		$resolved = self::resolveVillageRegionCenter($rx, $rz, $seed, $this->config, $gen);
		if($resolved === null){
			return;
		}
		[$h, $centerChunkX, $centerChunkZ, $centerBiome, $wellGroundY] = $resolved;

		$dxChunks = $chunkX - $centerChunkX;
		$dzChunks = $chunkZ - $centerChunkZ;
		if(abs($dxChunks) > 3 or abs($dzChunks) > 3){
			return;
		}

		$wellWorldX = ($centerChunkX << 4) + 5;
		$wellWorldZ = ($centerChunkZ << 4) + 5;
		$plazaX = $wellWorldX + 3;
		$plazaZ = $wellWorldZ + 3;

		if($centerBiome === -1){
			$centerBiome = $this->sampleBiome($plazaX, $plazaZ, $centerChunkX, $centerChunkZ, $gen);
			if(
				$centerBiome !== Biome::PLAINS and
				$centerBiome !== Biome::DESERT and
				$centerBiome !== Biome::BIRCH_FOREST and
				$centerBiome !== Biome::TAIGA and
				$centerBiome !== Biome::ICE_PLAINS
			){
				return;
			}
		}

		$isDesert = $centerBiome === Biome::DESERT;
		$isSnowy = $centerBiome === Biome::ICE_PLAINS;
		$woodVariant = ($centerBiome === Biome::TAIGA or $isSnowy) ? 1 : ($centerBiome === Biome::BIRCH_FOREST ? 2 : 0);

		if($wellGroundY < 0){
			$wellStats = $this->measureFootprint($wellWorldX, $wellWorldZ, 6, 6, $gen);
			if($wellStats === null or $wellStats[2] > 3){
				return;
			}
			$wellGroundY = $wellStats[0];
		}

		$chunkMinX = $chunkX << 4;
		$chunkMaxX = $chunkMinX + 15;
		$chunkMinZ = $chunkZ << 4;
		$chunkMaxZ = $chunkMinZ + 15;

		// 1. Place central well & surrounding 9x9 plaza apron
		if($this->overlapsChunk($wellWorldX, $wellWorldZ, 6, 6, $chunkMinX, $chunkMaxX, $chunkMinZ, $chunkMaxZ)){
			$this->placeStructureClipped(
				"well", $wellWorldX, $wellGroundY, $wellWorldZ, 0,
				$isDesert, $isSnowy, $woodVariant, $chunkMinX, $chunkMaxX, $chunkMinZ, $chunkMaxZ
			);
			$this->placePlazaApron($plazaX, $plazaZ, $wellGroundY, $isDesert, $chunkMinX, $chunkMaxX, $chunkMinZ, $chunkMaxZ);
		}

		// 2. Plan 4 cardinal main streets radiating from the Well plaza with streetlights & road-facing lots
		$vr = new Random($h ^ 0x55AA33CC);
		$roadLengths = [
			0 => 32 + $vr->nextBoundedInt(7), // North (-Z)
			1 => 32 + $vr->nextBoundedInt(7), // East (+X)
			2 => 32 + $vr->nextBoundedInt(7), // South (+Z)
			3 => 32 + $vr->nextBoundedInt(7), // West (-X)
		];

		// Carve straight 3-block-wide village streets first so houses sit cleanly beside them
		$dirVecs = [
			0 => [0, -1],
			1 => [1, 0],
			2 => [0, 1],
			3 => [-1, 0],
		];
		foreach($dirVecs as $dir => [$vx, $vz]){
			$len = $roadLengths[$dir];
			$ex = $plazaX + $vx * $len;
			$ez = $plazaZ + $vz * $len;
			$this->carveStreet($plazaX + $vx * 4, $plazaZ + $vz * 4, $ex, $ez, $isDesert, $h + $dir, $chunkMinX, $chunkMaxX, $chunkMinZ, $chunkMaxZ);
		}

		// Curated balanced roster of 12 buildings (civic buildings + farms + houses)
		$civic = ["blacksmith", "church", "library", "butcher shop"];
		$houses = ["tier 1 house", "tier 2 house", "tier 3 house", "tier 4 house", "tier 5 house"];
		$farms = ["tier 1 farm", "tier 2 farm"];

		$roster = [
			$civic[0],
			$houses[$vr->nextBoundedInt(count($houses))],
			$farms[$vr->nextBoundedInt(count($farms))],
			$civic[1 + $vr->nextBoundedInt(3)],
			$houses[$vr->nextBoundedInt(count($houses))],
			$houses[$vr->nextBoundedInt(count($houses))],
			$civic[1 + $vr->nextBoundedInt(3)],
			$farms[$vr->nextBoundedInt(count($farms))],
			$houses[$vr->nextBoundedInt(count($houses))],
			$civic[1 + $vr->nextBoundedInt(3)],
			$houses[$vr->nextBoundedInt(count($houses))],
			$houses[$vr->nextBoundedInt(count($houses))],
		];

		// 12 deterministic roadside lots: 3 slots along each of the 4 cardinal streets (alternating left/right sides)
		// Each lot: [axisDir, alongDist, sideSign (-1 left, +1 right), doorDesiredFacing]
		$lots = [];
		for($slot = 0; $slot < 3; ++$slot){
			$along = 12 + ($slot * 10);
			for($dir = 0; $dir < 4; ++$dir){
				$side = (($slot + $dir) & 1) === 0 ? 1 : -1;
				// If lot sits at +perp side of street, doorway must face -perp (back onto street)
				$desiredFacing = match($dir){
					0, 2 => ($side > 0 ? 3 : 1), // N/S street -> perpendicular is E(+X)/W(-X)
					default => ($side > 0 ? 0 : 2), // E/W street -> perpendicular is N(-Z)/S(+Z)
				};
				$lots[] = [$dir, $along, $side, $desiredFacing];
			}
		}

		$placedBoxes = [[$wellWorldX - 2, $wellWorldZ - 2, $wellWorldX + 7, $wellWorldZ + 7]];
		$placedCount = 0;

		foreach($lots as $idx => [$dir, $along, $side, $desiredFacing]){
			if($along > $roadLengths[$dir] - 2){
				continue;
			}
			$structName = $roster[$idx % count($roster)];
			if(!isset(self::$structures[$structName])){
				continue;
			}
			$spec = self::$structures[$structName];
			$origW = $spec["size"][0];
			$origD = $spec["size"][2];
			$rot = ($desiredFacing - $spec["doorDir"] + 4) & 3;
			[$rotW, $rotD] = ($rot & 1) === 1 ? [$origD, $origW] : [$origW, $origD];

			[$vx, $vz] = $dirVecs[$dir];
			// Perpendicular offset away from 3-wide road centerline (half road width = 2 + half building depth)
			if($dir === 0 || $dir === 2){
				$px = $side; $pz = 0;
				$halfPerp = (int) ceil($rotW / 2.0);
			}else{
				$px = 0; $pz = $side;
				$halfPerp = (int) ceil($rotD / 2.0);
			}

			$chosen = null;
			foreach([0, 3, -3, 6] as $shiftAlong){
				$aDist = $along + $shiftAlong;
				if($aDist < 10 || $aDist > $roadLengths[$dir] + 2){
					continue;
				}
				$cx = $plazaX + $vx * $aDist + $px * (2 + $halfPerp);
				$cz = $plazaZ + $vz * $aDist + $pz * (2 + $halfPerp);
				$ox = $cx - (int) ($rotW / 2);
				$oz = $cz - (int) ($rotD / 2);
				$maxX = $ox + $rotW - 1;
				$maxZ = $oz + $rotD - 1;

				// Keep 2-block breathing room between plots and never block the 3-block street corridor
				$overlap = false;
				foreach($placedBoxes as [$bx1, $bz1, $bx2, $bz2]){
					if($ox <= $bx2 + 2 && $maxX >= $bx1 - 2 && $oz <= $bz2 + 2 && $maxZ >= $bz1 - 2){
						$overlap = true;
						break;
					}
				}
				if($overlap){
					continue;
				}

				$stats = $this->measureFootprint($ox, $oz, $rotW, $rotD, $gen);
				if($stats === null || $stats[2] > 4){
					continue;
				}
				if($gen !== null && $this->hasFootprintBiomeMismatch($ox, $oz, $rotW, $rotD, $isDesert, $gen)){
					continue;
				}

				// Anchor close to median corner height so buildings neither float high nor sink deep
				$groundY = (int) round(($stats[0] + $stats[1]) * 0.5);
				$chosen = [$ox, $oz, $groundY, $maxX, $maxZ];
				break;
			}

			if($chosen === null){
				continue;
			}

			[$ox, $oz, $groundY, $maxX, $maxZ] = $chosen;
			$placedBoxes[] = [$ox, $oz, $maxX, $maxZ];
			++$placedCount;

			if($this->overlapsChunk($ox, $oz, $rotW, $rotD, $chunkMinX, $chunkMaxX, $chunkMinZ, $chunkMaxZ)){
				$this->placeStructureClipped(
					$structName, $ox, $groundY, $oz, $rot,
					$isDesert, $isSnowy, $woodVariant, $chunkMinX, $chunkMaxX, $chunkMinZ, $chunkMaxZ
				);
			}
		}

		// 3. Place classic village streetlights at plaza corners and along roadsides
		if(isset(self::$structures["streetlight"])){
			$lampSpots = [
				[$plazaX - 6, $plazaZ - 6],
				[$plazaX + 4, $plazaZ - 6],
				[$plazaX - 6, $plazaZ + 4],
				[$plazaX + 4, $plazaZ + 4],
				[$plazaX + 2, $plazaZ - 21],
				[$plazaX - 4, $plazaZ + 19],
				[$plazaX + 19, $plazaZ + 2],
				[$plazaX - 21, $plazaZ - 4],
			];
			foreach($lampSpots as [$lx, $lz]){
				$overlap = false;
				foreach($placedBoxes as [$bx1, $bz1, $bx2, $bz2]){
					if($lx <= $bx2 + 1 && ($lx + 2) >= $bx1 - 1 && $lz <= $bz2 + 1 && ($lz + 2) >= $bz1 - 1){
						$overlap = true;
						break;
					}
				}
				if($overlap){
					continue;
				}
				$lStats = $this->measureFootprint($lx, $lz, 3, 3, $gen);
				if($lStats === null || $lStats[2] > 3){
					continue;
				}
				$placedBoxes[] = [$lx, $lz, $lx + 2, $lz + 2];
				if($this->overlapsChunk($lx, $lz, 3, 3, $chunkMinX, $chunkMaxX, $chunkMinZ, $chunkMaxZ)){
					$this->placeStructureClipped(
						"streetlight", $lx, $lStats[1], $lz, 0,
						$isDesert, $isSnowy, $woodVariant, $chunkMinX, $chunkMaxX, $chunkMinZ, $chunkMaxZ
					);
				}
			}
		}
	}

	private function carveStreet(
		int $x0, int $z0, int $x1, int $z1, bool $isDesert, int $seed,
		int $cMinX, int $cMaxX, int $cMinZ, int $cMaxZ
	) : void{
		$dx = $x1 - $x0;
		$dz = $z1 - $z0;
		$steps = max(abs($dx), abs($dz));
		if($steps <= 0){
			return;
		}
		$sx = $dx / $steps;
		$sz = $dz / $steps;
		for($i = 0; $i <= $steps; ++$i){
			$cx = (int) round($x0 + $sx * $i);
			$cz = (int) round($z0 + $sz * $i);
			for($ox = -1; $ox <= 1; ++$ox){
				$wx = $cx + $ox;
				if($wx < $cMinX || $wx > $cMaxX){
					continue;
				}
				for($oz = -1; $oz <= 1; ++$oz){
					$wz = $cz + $oz;
					if($wz < $cMinZ || $wz > $cMaxZ){
						continue;
					}
					$gy = $this->getNaturalTerrainY($wx, $wz);
					if($gy < 63 || $gy > 88){
						continue;
					}
					$cur = $this->level->getBlockIdAt($wx, $gy, $wz);
					if($cur !== Block::GRASS && $cur !== Block::DIRT && $cur !== Block::SAND && $cur !== Block::PODZOL){
						continue;
					}
					if(BlockFactory::$solid[$this->level->getBlockIdAt($wx, $gy + 1, $wz)]){
						continue;
					}
					$pathBlock = ($isDesert || $cur === Block::SAND)
						? Block::SANDSTONE
						: (((abs(($wx + $seed) * 7 + $wz * 11) % 9) === 0) ? Block::COBBLESTONE : Block::GRAVEL);
					$this->setBlock($wx, $gy, $wz, $pathBlock, 0);
					$above = $this->level->getBlockIdAt($wx, $gy + 1, $wz);
					if($above === Block::TALL_GRASS || $above === Block::DANDELION || $above === Block::RED_FLOWER || $above === Block::DOUBLE_PLANT || $above === Block::SNOW_LAYER){
						$this->setBlock($wx, $gy + 1, $wz, Block::AIR, 0);
					}
				}
			}
		}
	}

	private static function vectorToCardinal(int $dx, int $dz) : int{
		if(abs($dx) >= abs($dz)){
			return $dx >= 0 ? 1 : 3; // East (+X) : West (-X)
		}
		return $dz >= 0 ? 2 : 0; // South (+Z) : North (-Z)
	}

	private function overlapsChunk(int $ox, int $oz, int $w, int $d, int $cMinX, int $cMaxX, int $cMinZ, int $cMaxZ) : bool{
		return ($ox + $w - 1 >= $cMinX) and ($ox <= $cMaxX) and ($oz + $d - 1 >= $cMinZ) and ($oz <= $cMaxZ);
	}

	private function sampleBiome(int $wx, int $wz, int $cx, int $cz, ?Normal $gen) : int{
		if($gen !== null){
			[, $bid] = $gen->sampleSurfaceInfo($wx, $wz);
			return $bid;
		}
		$chunk = $this->level->getChunk($cx, $cz);
		return $chunk !== null ? $chunk->getBiomeId($wx & 0x0f, $wz & 0x0f) : -1;
	}

	private function hasFootprintBiomeMismatch(int $ox, int $oz, int $w, int $d, bool $isDesert, Normal $gen) : bool{
		foreach([[$ox, $oz], [$ox + $w - 1, $oz], [$ox, $oz + $d - 1], [$ox + $w - 1, $oz + $d - 1]] as [$px, $pz]){
			[, $bid] = $gen->sampleSurfaceInfo($px, $pz);
			if($bid === Biome::OCEAN || $bid === Biome::RIVER || $bid === Biome::SWAMP){
				return true;
			}
			if($isDesert && $bid !== Biome::DESERT){
				return true;
			}
			if(!$isDesert && $bid === Biome::DESERT){
				return true;
			}
		}
		return false;
	}

	/**
	 * Sample underlying natural terrain across a building footprint, ignoring vegetation.
	 * Returns [minY, maxY, span] or null if water, cliff, or unloaded chunk appears.
	 *
	 * @return array{0:int,1:int,2:int}|null
	 */
	private function measureFootprint(int $ox, int $oz, int $w, int $d, ?Normal $gen = null) : ?array{
		$minY = 255;
		$maxY = 0;

		for($lx = 0; $lx < $w; $lx += max(1, (int) ($w / 3))){
			for($lz = 0; $lz < $d; $lz += max(1, (int) ($d / 3))){
				$wx = $ox + $lx;
				$wz = $oz + $lz;
				$y = $this->sampleFootprintY($wx, $wz, $gen);
				if($y < 63 or $y > 88){
					return null;
				}
				if($y < $minY) $minY = $y;
				if($y > $maxY) $maxY = $y;
			}
		}
		// Always check all 4 exact footprint corners too
		foreach([[$ox, $oz], [$ox + $w - 1, $oz], [$ox, $oz + $d - 1], [$ox + $w - 1, $oz + $d - 1]] as [$cx, $cz]){
			$y = $this->sampleFootprintY($cx, $cz, $gen);
			if($y < 63 or $y > 88){
				return null;
			}
			if($y < $minY) $minY = $y;
			if($y > $maxY) $maxY = $y;
		}

		return [$minY, $maxY, $maxY - $minY];
	}

	private function sampleFootprintY(int $wx, int $wz, ?Normal $gen) : int{
		if($gen !== null){
			[$sy, $bid] = $gen->sampleSurfaceInfo($wx, $wz);
			if($sy < 63 or $bid === Biome::OCEAN or $bid === Biome::RIVER){
				return -1;
			}
			return $sy;
		}
		return $this->getNaturalTerrainY($wx, $wz);
	}

	private function getNaturalTerrainY(int $x, int $z) : int{
		$chunk = $this->level->getChunk($x >> 4, $z >> 4);
		if($chunk === null){
			return -1;
		}
		$maxY = min(124, $this->level->getWorldHeight() - 2);
		$start = min($maxY, $chunk->getHighestBlockAt($x & 0x0f, $z & 0x0f) + 1);
		for($y = $start; $y >= 50; --$y){
			$id = $this->level->getBlockIdAt($x, $y, $z);
			if(
				$id === Block::GRASS or
				$id === Block::DIRT or
				$id === Block::SAND or
				$id === Block::SANDSTONE or
				$id === Block::STONE or
				$id === Block::PODZOL or
				$id === Block::GRAVEL or
				$id === Block::COBBLESTONE
			){
				return $y;
			}
			if($id === Block::STILL_WATER or $id === Block::WATER or $id === Block::ICE){
				return -1; // Never build over water/ice
			}
		}
		return -1;
	}

	private function placeStructureClipped(
		string $name, int $ox, int $oy, int $oz, int $rot,
		bool $isDesert, bool $isSnowy, int $woodVariant,
		int $cMinX, int $cMaxX, int $cMinZ, int $cMaxZ
	) : void{
		$spec = self::$structures[$name];
		$sizeX = $spec["size"][0];
		$sizeY = $spec["size"][1];
		$sizeZ = $spec["size"][2];
		$isFarm = strpos($name, "farm") !== false;

		$r = $rot & 3;
		[$rotW, $rotD] = ($r & 1) === 1 ? [$sizeZ, $sizeX] : [$sizeX, $sizeZ];

		// 1. Gently clear pre-existing trees/shrubs/cacti inside this chunk's slice of the building envelope
		for($rx = 0; $rx < $rotW; ++$rx){
			$wx = $ox + $rx;
			if($wx < $cMinX or $wx > $cMaxX) continue;
			for($rz = 0; $rz < $rotD; ++$rz){
				$wz = $oz + $rz;
				if($wz < $cMinZ or $wz > $cMaxZ) continue;
				for($ly = 1; $ly < $sizeY + 4; ++$ly){
					$wy = $oy + $ly;
					if($wy >= 126) break;
					$existing = $this->level->getBlockIdAt($wx, $wy, $wz);
					if(
						$existing === Block::LOG or $existing === Block::LEAVES or $existing === Block::LEAVES2 or
						$existing === Block::TALL_GRASS or $existing === Block::DANDELION or $existing === Block::RED_FLOWER or
						$existing === Block::DOUBLE_PLANT or $existing === Block::SNOW_LAYER or $existing === Block::CACTUS or
						$existing === Block::DEAD_BUSH or $existing === Block::SUGARCANE_BLOCK or $existing === Block::VINE or
						$existing === Block::BROWN_MUSHROOM or $existing === Block::RED_MUSHROOM or
						$existing === Block::GRASS or $existing === Block::DIRT or $existing === Block::SAND
					){
						$this->setBlock($wx, $wy, $wz, Block::AIR, 0);
					}
				}
			}
		}

		// 2. Place rotated NBT blocks strictly within current chunk bounds
		$cropId = ($woodVariant === 1) ? Block::POTATO_BLOCK : (($woodVariant === 2) ? Block::CARROT_BLOCK : Block::WHEAT_BLOCK);

		foreach($spec["blocks"] as [$lx, $ly, $lz, $id, $meta, $rotKind]){
			if($r === 0){
				$rx = $lx; $rz = $lz;
			}elseif($r === 1){
				$rx = $sizeZ - 1 - $lz; $rz = $lx;
			}elseif($r === 2){
				$rx = $sizeX - 1 - $lx; $rz = $sizeZ - 1 - $lz;
			}else{
				$rx = $lz; $rz = $sizeX - 1 - $lx;
			}

			$wx = $ox + $rx;
			$wz = $oz + $rz;
			if($wx < $cMinX or $wx > $cMaxX or $wz < $cMinZ or $wz > $cMaxZ){
				continue;
			}
			$wy = $oy + $ly;
			if($wy <= 4 or $wy >= 126){
				continue;
			}

			// Desert or regional wood palette adaptation
			if($isDesert){
				if($id === Block::COBBLESTONE or $id === Block::STONE_BRICK){
					$id = Block::SANDSTONE;
					$meta = 0;
				}elseif($id === Block::PLANKS){
					$id = Block::SANDSTONE;
					$meta = 2;
				}elseif($id === Block::LOG){
					$id = Block::SANDSTONE;
					$meta = 1;
					$rotKind = "none";
				}elseif($id === Block::COBBLESTONE_STAIRS or $id === Block::OAK_STAIRS){
					$id = Block::SANDSTONE_STAIRS;
				}elseif($id === Block::GRASS){
					$id = Block::SAND;
					$meta = 0;
				}
			}else{
				if($id === Block::PLANKS or $id === Block::WOODEN_STAIRS){
					if($id === Block::PLANKS) $meta = $woodVariant;
				}elseif($id === Block::LOG){
					$meta = ($meta & 12) | $woodVariant;
				}
			}

			$finalMeta = self::rotateMeta($meta, $rotKind, $r);
			$this->setBlock($wx, $wy, $wz, $id, $finalMeta);

			// Add subtle snow dusting on top of snowy village roofs (skip stairs/torches/doors)
			if($isSnowy and $ly >= $sizeY - 2 and $wy + 1 < 126 and ($id === Block::PLANKS or $id === Block::LOG or $id === Block::COBBLESTONE)){
				if($this->level->getBlockIdAt($wx, $wy + 1, $wz) === Block::AIR){
					$this->setBlock($wx, $wy + 1, $wz, Block::SNOW_LAYER, 0);
				}
			}

			// Plant mature crops naturally on top of farm plots
			if($isFarm and $id === Block::FARMLAND and $wy + 1 < 126){
				$stage = 3 + (abs($wx * 17 + $wz * 31) % 5);
				$this->setBlock($wx, $wy + 1, $wz, $cropId, $stage);
			}

			// Solid natural foundation bedding up to 5 blocks down when sitting on gentle slopes
			if($ly === 0 and $id !== Block::AIR and $id !== Block::WATER and $id !== Block::STILL_WATER){
				$fillId = $isDesert ? Block::SANDSTONE : ($id === Block::LOG || $id === Block::COBBLESTONE ? Block::COBBLESTONE : Block::DIRT);
				for($dy = 1; $dy <= 5; ++$dy){
					$by = $wy - $dy;
					if($by <= 5) break;
					$below = $this->level->getBlockIdAt($wx, $by, $wz);
					if($below === Block::AIR or $below === Block::WATER or $below === Block::STILL_WATER){
						$this->setBlock($wx, $by, $wz, $fillId, 0);
					}else{
						break;
					}
				}
			}
		}
	}

	private function placePlazaApron(int $cx, int $cz, int $groundY, bool $isDesert, int $cMinX, int $cMaxX, int $cMinZ, int $cMaxZ) : void{
		for($dx = -4; $dx <= 4; ++$dx){
			$wx = $cx + $dx;
			if($wx < $cMinX or $wx > $cMaxX) continue;
			for($dz = -4; $dz <= 4; ++$dz){
				$wz = $cz + $dz;
				if($wz < $cMinZ or $wz > $cMaxZ) continue;
				$dist = sqrt($dx * $dx + $dz * $dz);
				if($dist < 3.0 or $dist > 4.6){
					continue;
				}
				if((abs($wx * 29 + $wz * 13) & 3) === 0){
					continue; // Soft feathered plaza edge
				}
				$gy = $this->getNaturalTerrainY($wx, $wz);
				if($gy >= $groundY - 1 and $gy <= $groundY + 1){
					$this->setBlock($wx, $gy, $wz, $isDesert ? Block::SANDSTONE : Block::GRAVEL, 0);
					$above = $this->level->getBlockIdAt($wx, $gy + 1, $wz);
					if($above === Block::TALL_GRASS or $above === Block::DANDELION or $above === Block::RED_FLOWER){
						$this->setBlock($wx, $gy + 1, $wz, Block::AIR, 0);
					}
				}
			}
		}
	}

	private function carveOrganicPath(
		int $x0, int $z0, int $x1, int $z1, bool $isDesert, int $seed,
		int $cMinX, int $cMaxX, int $cMinZ, int $cMaxZ
	) : void{
		$dx = $x1 - $x0;
		$dz = $z1 - $z0;
		$len = (int) ceil(sqrt($dx * $dx + $dz * $dz));
		if($len <= 2){
			return;
		}
		// Perpendicular unit vector for gentle sinusoidal meander
		$px = -$dz / $len;
		$pz = $dx / $len;
		$phase = ($seed & 255) * 0.1;

		for($s = 3; $s <= $len; ++$s){
			$t = $s / $len;
			// Envelope peaks mid-path and returns cleanly to zero at well & doorway
			$curve = sin($t * 3.14159) * sin($t * 4.5 + $phase) * 2.2;
			$mx = (int) round($x0 + $dx * $t + $px * $curve);
			$mz = (int) round($z0 + $dz * $t + $pz * $curve);

			for($ox = -1; $ox <= 1; ++$ox){
				$wx = $mx + $ox;
				if($wx < $cMinX or $wx > $cMaxX) continue;
				for($oz = -1; $oz <= 1; ++$oz){
					$wz = $mz + $oz;
					if($wz < $cMinZ or $wz > $cMaxZ) continue;
					// Keep 2-block-feeling organic path by skipping outer corners
					if(abs($ox) + abs($oz) >= 2){
						continue;
					}
					if(abs($ox) + abs($oz) === 1 and (abs($wx * 19 + $wz * 37) % 3 === 0)){
						continue;
					}
					$gy = $this->getNaturalTerrainY($wx, $wz);
					if($gy < 63 or $gy > 86){
						continue;
					}
					$cur = $this->level->getBlockIdAt($wx, $gy, $wz);
					if($cur !== Block::GRASS and $cur !== Block::DIRT and $cur !== Block::SAND and $cur !== Block::PODZOL){
						continue;
					}
					if(BlockFactory::$solid[$this->level->getBlockIdAt($wx, $gy + 1, $wz)]){
						continue;
					}
					$pathBlock = ($isDesert || $cur === Block::SAND)
						? Block::SANDSTONE
						: (((abs($wx * 7 + $wz * 11) % 7) === 0) ? Block::DIRT : Block::GRAVEL);
					$pathData = ($pathBlock === Block::DIRT) ? 1 : 0; // Coarse dirt accents
					$this->setBlock($wx, $gy, $wz, $pathBlock, $pathData);
					$above = $this->level->getBlockIdAt($wx, $gy + 1, $wz);
					if($above === Block::TALL_GRASS or $above === Block::DANDELION or $above === Block::RED_FLOWER or $above === Block::DOUBLE_PLANT or $above === Block::SNOW_LAYER){
						$this->setBlock($wx, $gy + 1, $wz, Block::AIR, 0);
					}
				}
			}
		}
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
