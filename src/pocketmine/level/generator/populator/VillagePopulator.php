<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\level\generator\populator;

use Closure;
use pocketmine\block\Block;
use pocketmine\level\biome\Biome;
use pocketmine\level\ChunkManager;
use pocketmine\nbt\BigEndianNBTStream;
use pocketmine\utils\Random;
use function abs;
use function count;
use function file_get_contents;
use function floor;
use function is_file;
use function max;
use function min;
use function str_contains;
use const pocketmine\RESOURCE_PATH;

/**
 * Classic cross-edition Village generator using PocketMine/Vanilla NBT structure templates.
 */
class VillagePopulator extends Populator{

	private const REGION_SIZE = 22;
	private const MARGIN = 3;

	/** @var array<string, array{size: array{int, int, int}, blocks: array<int, array{int, int, int, int}>, desertBlocks: array<int, array{int, int, int, int}>}> */
	private static array $structureCache = [];

	/** @var Closure(int, int): array{int, int} */
	private Closure $terrainProbe;

	/**
	 * @param Closure(int, int): array{int, int} $terrainProbe returns [surfaceY, biomeId]
	 */
	public function __construct(Closure $terrainProbe){
		$this->terrainProbe = $terrainProbe;
	}

	public function populate(ChunkManager $level, int $chunkX, int $chunkZ, Random $random){
		$rx = (int) floor($chunkX / self::REGION_SIZE);
		$rz = (int) floor($chunkZ / self::REGION_SIZE);

		$rSeed = $this->mix($level->getSeed(), $rx, $rz);
		$span = self::REGION_SIZE - self::MARGIN * 2;
		$vcx = $rx * self::REGION_SIZE + self::MARGIN + ($rSeed & 0x7fffffff) % $span;
		$vcz = $rz * self::REGION_SIZE + self::MARGIN + (($rSeed >> 11) & 0x7fffffff) % $span;

		$dx = $chunkX - $vcx;
		$dz = $chunkZ - $vcz;
		if(abs($dx) > 1 || abs($dz) > 1){
			return;
		}

		// Center validity check (shared deterministically across all 9 chunks of this village)
		$centerX = ($vcx << 4) + 8;
		$centerZ = ($vcz << 4) + 8;
		[$centerY, $centerBiome] = ($this->terrainProbe)($centerX, $centerZ);
		if($centerY < 64 || $centerY > 88){
			return;
		}
		if($centerBiome !== Biome::PLAINS && $centerBiome !== Biome::DESERT){
			return;
		}

		// Ensure center area isn't on a steep cliff
		$minY = $centerY;
		$maxY = $centerY;
		foreach([[-12, 0], [12, 0], [0, -12], [0, 12]] as [$ox, $oz]){
			[$ny, $nb] = ($this->terrainProbe)($centerX + $ox, $centerZ + $oz);
			if($nb === Biome::OCEAN || $nb === Biome::RIVER){
				return;
			}
			$minY = min($minY, $ny);
			$maxY = max($maxY, $ny);
		}
		if(($maxY - $minY) > 6){
			return;
		}

		$isDesert = ($centerBiome === Biome::DESERT);
		$chunk = $level->getChunk($chunkX, $chunkZ);
		if($chunk === null){
			return;
		}

		// Verify this slot chunk itself is dry land and relatively gentle
		$localBaseX = $chunkX << 4;
		$localBaseZ = $chunkZ << 4;
		[$slotY, $slotBiome] = ($this->terrainProbe)($localBaseX + 8, $localBaseZ + 8);
		if($slotY < 64 || $slotY > 92 || $slotBiome === Biome::OCEAN || $slotBiome === Biome::RIVER){
			return;
		}

		$localRand = new Random($this->mix($rSeed, $dx + 7, $dz + 13));

		if($dx === 0 && $dz === 0){
			$this->placePaths($level, $localBaseX, $localBaseZ, true, true, $isDesert);
			$this->placeStructure($level, "well.nbt", $localBaseX + 5, $slotY - 1, $localBaseZ + 5, $isDesert, false);
			$this->placeStructure($level, "streetlight.nbt", $localBaseX + 2, $slotY, $localBaseZ + 12, $isDesert, true);
			return;
		}

		// Cardinal chunks carry road lines toward the center well
		if($dx === 0){
			$this->placePaths($level, $localBaseX, $localBaseZ, false, true, $isDesert);
		}elseif($dz === 0){
			$this->placePaths($level, $localBaseX, $localBaseZ, true, false, $isDesert);
		}

		// Select structure for this outer village chunk slot
		$slotPool = $this->structuresForSlot($dx, $dz, $localRand);
		$chosen = $slotPool[$localRand->nextBoundedInt(count($slotPool))];
		$struct = self::loadStructure($chosen);
		if($struct === null){
			return;
		}

		[$sx, $sy, $sz] = $struct["size"];
		$ox = $localBaseX + max(1, (16 - $sx) >> 1);
		$oz = $localBaseZ + max(1, (16 - $sz) >> 1);
		// Keep cardinal road strip clear if structure sits near middle
		if($dx === 0 && $ox <= $localBaseX + 9 && ($ox + $sx) >= $localBaseX + 7){
			$ox = $localBaseX + ($dz < 0 ? 1 : max(1, 15 - $sx));
		}
		if($dz === 0 && $oz <= $localBaseZ + 9 && ($oz + $sz) >= $localBaseZ + 7){
			$oz = $localBaseZ + ($dx < 0 ? 1 : max(1, 15 - $sz));
		}

		$isFarm = str_contains($chosen, "farm");
		$groundY = $this->medianSurfaceY($level, $ox, $oz, $sx, $sz);
		if($groundY < 63){
			return;
		}
		$this->placeStructure($level, $chosen, $ox, $groundY, $oz, $isDesert, !$isFarm, $isFarm, $localRand);
	}

	/**
	 * @return string[]
	 */
	private function structuresForSlot(int $dx, int $dz, Random $random) : array{
		if($dx === 1 && $dz === 0){
			return ["blacksmith.nbt", "butcher shop.nbt"];
		}
		if($dx === -1 && $dz === 0){
			return ["church.nbt", "library.nbt"];
		}
		if($dx === 0 && $dz === 1){
			return ["tier 4 house.nbt", "tier 5 house.nbt"];
		}
		if($dx === 0 && $dz === -1){
			return ["tier 1 farm.nbt", "tier 2 farm.nbt", "tier 3 house.nbt"];
		}
		if($random->nextBoundedInt(4) === 0){
			return ["tier 1 farm.nbt", "tier 2 farm.nbt"];
		}
		return ["tier 1 house.nbt", "tier 2 house.nbt", "tier 3 house.nbt", "tier 4 house.nbt"];
	}

	private function placePaths(ChunkManager $level, int $baseX, int $baseZ, bool $eastWest, bool $northSouth, bool $isDesert) : void{
		$pathId = $isDesert ? Block::SANDSTONE : Block::GRAVEL;
		$curbId = $isDesert ? Block::SAND : Block::COBBLESTONE;
		if($eastWest){
			for($x = 0; $x < 16; ++$x){
				for($z = 6; $z <= 8; ++$z){
					$this->paintPathColumn($level, $baseX + $x, $baseZ + $z, ($z === 6 || $z === 8) && $x % 3 === 0 ? $curbId : $pathId);
				}
			}
		}
		if($northSouth){
			for($z = 0; $z < 16; ++$z){
				for($x = 6; $x <= 8; ++$x){
					$this->paintPathColumn($level, $baseX + $x, $baseZ + $z, ($x === 6 || $x === 8) && $z % 3 === 0 ? $curbId : $pathId);
				}
			}
		}
	}

	private function paintPathColumn(ChunkManager $level, int $wx, int $wz, int $blockId) : void{
		$y = $this->highestSolidY($level, $wx, $wz);
		if($y <= 62 || $y >= $level->getWorldHeight() - 4){
			return;
		}
		$top = $level->getBlockIdAt($wx, $y, $wz);
		if($top === Block::STILL_WATER || $top === Block::WATER){
			return;
		}
		$level->setBlockIdAt($wx, $y, $wz, $blockId);
		$level->setBlockDataAt($wx, $y, $wz, 0);
		for($yy = 1; $yy <= 3; ++$yy){
			$above = $level->getBlockIdAt($wx, $y + $yy, $wz);
			if($above === Block::TALL_GRASS || $above === Block::DANDELION || $above === Block::RED_FLOWER || $above === Block::DOUBLE_PLANT || $above === Block::SNOW_LAYER){
				$level->setBlockIdAt($wx, $y + $yy, $wz, Block::AIR);
				$level->setBlockDataAt($wx, $y + $yy, $wz, 0);
			}
		}
	}

	private function placeStructure(
		ChunkManager $level,
		string $filename,
		int $originX,
		int $originY,
		int $originZ,
		bool $isDesert,
		bool $fillFoundation = true,
		bool $plantWheat = false,
		?Random $random = null
	) : void{
		$struct = self::loadStructure($filename);
		if($struct === null){
			return;
		}
		[$sx, $sy, $sz] = $struct["size"];
		$baseBlock = $isDesert ? Block::SANDSTONE : Block::COBBLESTONE;

		// Clear bounding space & lay level foundation down to solid earth
		for($x = 0; $x < $sx; ++$x){
			for($z = 0; $z < $sz; ++$z){
				$wx = $originX + $x;
				$wz = $originZ + $z;
				if($fillFoundation){
					for($fy = $originY - 1; $fy >= max(50, $originY - 8); --$fy){
						$cur = $level->getBlockIdAt($wx, $fy, $wz);
						if($cur !== Block::AIR && $cur !== Block::STILL_WATER && $cur !== Block::WATER && $cur !== Block::TALL_GRASS && $cur !== Block::SNOW_LAYER){
							break;
						}
						$level->setBlockIdAt($wx, $fy, $wz, $baseBlock);
						$level->setBlockDataAt($wx, $fy, $wz, 0);
					}
				}
				for($cy = 0; $cy < $sy + 2; ++$cy){
					$wy = $originY + $cy;
					if($wy >= $level->getWorldHeight() - 1){
						break;
					}
					$level->setBlockIdAt($wx, $wy, $wz, Block::AIR);
					$level->setBlockDataAt($wx, $wy, $wz, 0);
				}
			}
		}

		$blocks = $isDesert ? $struct["desertBlocks"] : $struct["blocks"];
		foreach($blocks as [$bx, $by, $bz, $id, $meta]){
			$wx = $originX + $bx;
			$wy = $originY + $by;
			$wz = $originZ + $bz;
			if($wy <= 1 || $wy >= $level->getWorldHeight()){
				continue;
			}
			$level->setBlockIdAt($wx, $wy, $wz, $id);
			$level->setBlockDataAt($wx, $wy, $wz, $meta);

			if($plantWheat && $id === Block::FARMLAND && $wy + 1 < $level->getWorldHeight()){
				$age = $random !== null ? $random->nextRange(4, 7) : 6;
				$level->setBlockIdAt($wx, $wy + 1, $wz, Block::WHEAT_BLOCK);
				$level->setBlockDataAt($wx, $wy + 1, $wz, $age);
			}
		}
	}

	private function medianSurfaceY(ChunkManager $level, int $ox, int $oz, int $sx, int $sz) : int{
		$sum = 0;
		$cnt = 0;
		foreach([[0, 0], [$sx - 1, 0], [0, $sz - 1], [$sx - 1, $sz - 1], [$sx >> 1, $sz >> 1]] as [$dx, $dz]){
			$y = $this->highestSolidY($level, $ox + $dx, $oz + $dz);
			if($y > 0){
				$sum += $y;
				++$cnt;
			}
		}
		return $cnt > 0 ? (int) floor($sum / $cnt) : 64;
	}

	private function highestSolidY(ChunkManager $level, int $x, int $z) : int{
		$chunk = $level->getChunk($x >> 4, $z >> 4);
		if($chunk === null){
			return -1;
		}
		$maxY = $level->getWorldHeight() - 1;
		$start = min($maxY, max(64, $chunk->getHighestBlockAt($x & 0x0f, $z & 0x0f) + 2));
		for($y = $start; $y > 0; --$y){
			$b = $chunk->getBlockId($x & 0x0f, $y, $z & 0x0f);
			if($b !== Block::AIR && $b !== Block::LEAVES && $b !== Block::LEAVES2 && $b !== Block::LOG && $b !== Block::LOG2 && $b !== Block::SNOW_LAYER && $b !== Block::TALL_GRASS && $b !== Block::DOUBLE_PLANT){
				return $y;
			}
		}
		return -1;
	}

	private function mix(int $seed, int $a, int $b) : int{
		$h = ($seed ^ ($a * 374761393) ^ ($b * 668265263)) & 0x7fffffff;
		$h = (($h ^ ($h >> 13)) * 1274126177) & 0x7fffffff;
		return $h ^ ($h >> 16);
	}

	private static function loadStructure(string $filename) : ?array{
		if(isset(self::$structureCache[$filename])){
			return self::$structureCache[$filename];
		}
		$path = RESOURCE_PATH . "vanilla/structures/village/" . $filename;
		if(!is_file($path)){
			return null;
		}
		$raw = @file_get_contents($path);
		if($raw === false){
			return null;
		}
		$nbt = (new BigEndianNBTStream())->readCompressed($raw);
		$sizeTag = $nbt->getListTag("size");
		$palTag = $nbt->getListTag("palette");
		$blocksTag = $nbt->getListTag("blocks");
		if($sizeTag === null || $palTag === null || $blocksTag === null){
			return null;
		}

		$size = [
			(int) $sizeTag->get(0)->getValue(),
			(int) $sizeTag->get(1)->getValue(),
			(int) $sizeTag->get(2)->getValue()
		];
		$normalPal = [];
		$desertPal = [];
		foreach($palTag as $idx => $entry){
			$name = $entry->getString("Name");
			$props = $entry->getCompoundTag("Properties");
			$normalPal[$idx] = self::mapPaletteBlock($name, $props, false);
			$desertPal[$idx] = self::mapPaletteBlock($name, $props, true);
		}

		$normalBlocks = [];
		$desertBlocks = [];
		foreach($blocksTag as $bTag){
			$state = (int) $bTag->getInt("state");
			$posTag = $bTag->getListTag("pos");
			if($posTag === null || !isset($normalPal[$state])){
				continue;
			}
			$bx = (int) $posTag->get(0)->getValue();
			$by = (int) $posTag->get(1)->getValue();
			$bz = (int) $posTag->get(2)->getValue();
			[$idN, $metaN] = $normalPal[$state];
			if($idN !== Block::AIR){
				$normalBlocks[] = [$bx, $by, $bz, $idN, $metaN];
			}
			[$idD, $metaD] = $desertPal[$state];
			if($idD !== Block::AIR){
				$desertBlocks[] = [$bx, $by, $bz, $idD, $metaD];
			}
		}

		return self::$structureCache[$filename] = [
			"size" => $size,
			"blocks" => $normalBlocks,
			"desertBlocks" => $desertBlocks
		];
	}

	/**
	 * @return array{int, int}
	 */
	private static function mapPaletteBlock(string $name, mixed $props, bool $desert) : array{
		$prop = function(string $key, string $default = "") use ($props) : string{
			if($props !== null && $props->hasTag($key)){
				return (string) $props->getString($key);
			}
			return $default;
		};

		return match($name){
			"minecraft:air" => [Block::AIR, 0],
			"minecraft:cobblestone" => [$desert ? Block::SANDSTONE : Block::COBBLESTONE, 0],
			"minecraft:planks" => [$desert ? Block::SANDSTONE : Block::PLANKS, $desert ? 2 : 0],
			"minecraft:log" => [$desert ? Block::SANDSTONE : Block::LOG, 0],
			"minecraft:double_stone_slab" => [$desert ? Block::SANDSTONE : Block::DOUBLE_STONE_SLAB, $desert ? 2 : 0],
			"minecraft:stone_slab" => [Block::STONE_SLAB, $desert ? 1 : 0],
			"minecraft:dirt" => [$desert ? Block::SAND : Block::DIRT, 0],
			"minecraft:grass" => [$desert ? Block::SAND : Block::GRASS, 0],
			"minecraft:farmland" => [Block::FARMLAND, (int) $prop("moisture", "0")],
			"minecraft:fence" => [Block::FENCE, 0],
			"minecraft:iron_bars" => [Block::IRON_BARS, 0],
			"minecraft:glass_pane" => [Block::GLASS_PANE, 0],
			"minecraft:bookshelf" => [Block::BOOKSHELF, 0],
			"minecraft:crafting_table" => [Block::CRAFTING_TABLE, 0],
			"minecraft:wooden_pressure_plate" => [Block::WOODEN_PRESSURE_PLATE, 0],
			"minecraft:wool" => [Block::WOOL, $prop("color") === "black" ? 15 : 0],
			"minecraft:water" => [Block::STILL_WATER, 0],
			"minecraft:lava" => [Block::STILL_LAVA, 0],
			"minecraft:chest" => [Block::CHEST, self::sideFacingMeta($prop("facing", "north"))],
			"minecraft:furnace" => [Block::FURNACE, self::sideFacingMeta($prop("facing", "north"))],
			"minecraft:ladder" => [Block::LADDER, self::sideFacingMeta($prop("facing", "north"))],
			"minecraft:torch" => [Block::TORCH, self::torchFacingMeta($prop("facing", "up"))],
			"minecraft:oak_stairs" => [$desert ? Block::SANDSTONE_STAIRS : Block::OAK_STAIRS, self::stairFacingMeta($prop("facing", "north"))],
			"minecraft:stone_stairs" => [$desert ? Block::SANDSTONE_STAIRS : Block::STONE_STAIRS, self::stairFacingMeta($prop("facing", "north"))],
			"minecraft:wooden_door" => [Block::WOODEN_DOOR_BLOCK, self::doorMeta($prop("facing", "north"), $prop("half", "lower"), $prop("hinge", "left"))],
			default => [Block::AIR, 0]
		};
	}

	private static function stairFacingMeta(string $facing) : int{
		return match($facing){
			"east" => 0,
			"west" => 1,
			"south" => 2,
			default => 3 // north
		};
	}

	private static function sideFacingMeta(string $facing) : int{
		return match($facing){
			"south" => 3,
			"west" => 4,
			"east" => 5,
			default => 2 // north
		};
	}

	private static function torchFacingMeta(string $facing) : int{
		return match($facing){
			"east" => 1,
			"west" => 2,
			"south" => 3,
			"north" => 4,
			default => 5 // up
		};
	}

	private static function doorMeta(string $facing, string $half, string $hinge) : int{
		if($half === "upper"){
			return 8 | ($hinge === "right" ? 1 : 0);
		}
		return match($facing){
			"east" => 0,
			"south" => 1,
			"west" => 2,
			default => 3 // north
		};
	}
}
