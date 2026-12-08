<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\level\generator\populator;

use pocketmine\block\Block;
use pocketmine\level\ChunkManager;
use pocketmine\nbt\BigEndianNBTStream;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\ListTag;
use function file_exists;
use function file_get_contents;
use function str_replace;
use function str_starts_with;
use function substr;

/**
 * Loads official Mojang Java .nbt structure templates (supports both single "palette" and
 * variant "palettes"), converts 1.13-1.21 block states cleanly into universal Axiom/0.15.10+
 * block IDs & metadata, rotates pieces by 0/90/180/270 deg, and places them into ClippedChunkManager.
 */
final class VanillaNbtStructure{

	/** @var array<string, array{size: array{0:int,1:int,2:int}, palettes: array<int, array<int, array{0:int,1:int,2:string}>>, blocks: array<int, array{0:int,1:int,2:int,3:int}>}> */
	private static array $cache = [];

	private static ?BigEndianNBTStream $nbt = null;

	/**
	 * Load and cache a .nbt structure relative to vanilla/structures/ (without .nbt suffix).
	 *
	 * @return array{size: array{0:int,1:int,2:int}, palettes: array<int, array<int, array{0:int,1:int,2:string}>>, blocks: array<int, array{0:int,1:int,2:int,3:int}>}|null
	 */
	public static function load(string $relPath) : ?array{
		if(isset(self::$cache[$relPath])){
			return self::$cache[$relPath];
		}

		$fullPath = str_starts_with($relPath, "axiom/")
			? \pocketmine\RESOURCE_PATH . "axiom/structures/" . substr($relPath, 6) . ".nbt"
			: \pocketmine\RESOURCE_PATH . "vanilla/structures/" . $relPath . ".nbt";
		if(!file_exists($fullPath)){
			return null;
		}
		$raw = @file_get_contents($fullPath);
		if($raw === false){
			return null;
		}

		if(self::$nbt === null){
			self::$nbt = new BigEndianNBTStream();
		}
		$root = @self::$nbt->readCompressed($raw);
		if(!($root instanceof CompoundTag)){
			return null;
		}

		$sizeTag = $root->getListTag("size");
		if($sizeTag === null){
			return null;
		}
		$sz = $sizeTag->getAllValues();
		if(count($sz) < 3){
			return null;
		}

		$palettes = [];
		$singlePalette = $root->getListTag("palette");
		if($singlePalette instanceof ListTag){
			$palettes[] = self::parsePalette($singlePalette);
		}else{
			$multiPalettes = $root->getListTag("palettes");
			if($multiPalettes instanceof ListTag){
				foreach($multiPalettes as $subList){
					if($subList instanceof ListTag){
						$palettes[] = self::parsePalette($subList);
					}
				}
			}
		}
		if(empty($palettes)){
			return null;
		}

		$blocks = [];
		$blocksList = $root->getListTag("blocks");
		if($blocksList instanceof ListTag){
			foreach($blocksList as $b){
				if(!($b instanceof CompoundTag)){
					continue;
				}
				$posTag = $b->getListTag("pos");
				if($posTag === null){
					continue;
				}
				$pos = $posTag->getAllValues();
				$state = $b->getInt("state", 0);
				$blocks[] = [(int) $pos[0], (int) $pos[1], (int) $pos[2], $state];
			}
		}

		self::$cache[$relPath] = [
			"size" => [(int) $sz[0], (int) $sz[1], (int) $sz[2]],
			"palettes" => $palettes,
			"blocks" => $blocks
		];
		return self::$cache[$relPath];
	}

	/**
	 * @return array<int, array{0:int,1:int,2:string}>
	 */
	private static function parsePalette(ListTag $paletteTag) : array{
		$out = [];
		foreach($paletteTag as $idx => $entry){
			if(!($entry instanceof CompoundTag)){
				continue;
			}
			$name = $entry->getString("Name", "minecraft:air");
			$props = [];
			if($entry->hasTag("Properties")){
				$propTag = $entry->getCompoundTag("Properties");
				if($propTag !== null){
					foreach($propTag as $k => $v){
						$props[$k] = (string) $v->getValue();
					}
				}
			}
			$out[$idx] = self::mapPaletteBlock($name, $props);
		}
		return $out;
	}

	/**
	 * Place a cached NBT template rotated cleanly into ClippedChunkManager.
	 * rotSteps: 0 = +X/+Z, 1 = 90deg CW, 2 = 180deg, 3 = 270deg CW.
	 */
	public static function place(
		ChunkManager $out,
		string $relPath,
		int $originX,
		int $originY,
		int $originZ,
		int $rotSteps = 0,
		bool $placeAir = false,
		int $paletteVariantSeed = 0,
		bool $underwater = false,
		?callable $blockFilter = null
	) : bool{
		$tpl = self::load($relPath);
		if($tpl === null){
			return false;
		}
		[$sx, $sy, $sz] = $tpl["size"];
		$rotSteps = (($rotSteps % 4) + 4) % 4;
		$palCount = count($tpl["palettes"]);
		$palette = $tpl["palettes"][abs($paletteVariantSeed) % $palCount];

		$rotW = ($rotSteps === 1 || $rotSteps === 3) ? $sz : $sx;
		$rotD = ($rotSteps === 1 || $rotSteps === 3) ? $sx : $sz;
		// Quick AABB chunk overlap reject when ClippedChunkManager is used
		if($out instanceof ClippedChunkManager){
			if(
				($originX + $rotW - 1) < $out->getMinX() ||
				$originX > $out->getMaxX() ||
				($originZ + $rotD - 1) < $out->getMinZ() ||
				$originZ > $out->getMaxZ()
			){
				return true;
			}
		}

		foreach($tpl["blocks"] as [$lx, $ly, $lz, $state]){
			if(!isset($palette[$state])){
				continue;
			}
			[$id, $meta, $rotKind] = $palette[$state];
			if($rotKind === "skip"){
				continue;
			}
			if($id === Block::AIR && !$placeAir){
				continue;
			}

			switch($rotSteps){
				case 1: // 90 deg CW: (x, z) -> (sz - 1 - z, x)
					$rx = $sz - 1 - $lz;
					$rz = $lx;
					break;
				case 2: // 180 deg: (x, z) -> (sx - 1 - x, sz - 1 - z)
					$rx = $sx - 1 - $lx;
					$rz = $sz - 1 - $lz;
					break;
				case 3: // 270 deg CW: (x, z) -> (z, sx - 1 - x)
					$rx = $lz;
					$rz = $sx - 1 - $lx;
					break;
				default:
					$rx = $lx;
					$rz = $lz;
					break;
			}

			$wx = $originX + $rx;
			$wy = $originY + $ly;
			$wz = $originZ + $rz;
			if($wy <= 1 || $wy >= 125){
				continue;
			}
			if($out instanceof ClippedChunkManager && !$out->contains($wx, $wz)){
				continue;
			}

			if($rotSteps !== 0 && $rotKind !== "none"){
				$meta = self::rotateMeta($rotKind, $meta, $rotSteps);
			}
			if($underwater && $id === Block::AIR){
				$id = Block::STILL_WATER;
				$meta = 0;
			}
			if($blockFilter !== null){
				$filtered = $blockFilter($id, $meta, $wx, $wy, $wz, $lx, $ly, $lz);
				if($filtered === null){
					continue;
				}
				[$id, $meta] = $filtered;
			}

			$out->setBlockIdAt($wx, $wy, $wz, $id);
			$out->setBlockDataAt($wx, $wy, $wz, $meta);
		}
		return true;
	}

	/**
	 * Returns rotated [widthX, heightY, depthZ] for a cached template.
	 *
	 * @return array{0:int,1:int,2:int}|null
	 */
	public static function getRotatedSize(string $relPath, int $rotSteps = 0) : ?array{
		$tpl = self::load($relPath);
		if($tpl === null){
			return null;
		}
		[$sx, $sy, $sz] = $tpl["size"];
		$r = (($rotSteps % 4) + 4) % 4;
		return ($r === 1 || $r === 3) ? [$sz, $sy, $sx] : [$sx, $sy, $sz];
	}

	public static function rotateMeta(string $rotKind, int $meta, int $steps) : int{
		$steps = (($steps % 4) + 4) % 4;
		if($steps === 0){
			return $meta;
		}
		switch($rotKind){
			case "log":
				$wood = $meta & 0x03;
				$orient = $meta & 0x0C;
				if($steps === 1 || $steps === 3){
					if($orient === 4){
						return $wood | 8;
					}elseif($orient === 8){
						return $wood | 4;
					}
				}
				return $meta;

			case "pillar":
				// Quartz/Bone block: 0=Y, 4=X, 8=Z (or 1/2 depending on bedrock)
				$base = $meta & 0x03;
				$orient = $meta & 0x0C;
				if($steps === 1 || $steps === 3){
					if($orient === 4){
						return $base | 8;
					}elseif($orient === 8){
						return $base | 4;
					}
				}
				return $meta;

			case "stairs":
				// 0=east(+X), 1=west(-X), 2=south(+Z), 3=north(-Z); bit 4 = upside down
				$upper = $meta & 0x04;
				$dir = $meta & 0x03;
				static $cw = [0 => 2, 2 => 1, 1 => 3, 3 => 0];
				for($i = 0; $i < $steps; ++$i){
					$dir = $cw[$dir] ?? $dir;
				}
				return $dir | $upper;

			case "horiz":
				// Chest / Furnace / Ladder / Sign wall / Banner: 2=N, 3=S, 4=W, 5=E
				static $hw = [2 => 5, 5 => 3, 3 => 4, 4 => 2];
				for($i = 0; $i < $steps; ++$i){
					$meta = $hw[$meta] ?? $meta;
				}
				return $meta;

			case "end_rod":
				// 0=down, 1=up, 2=N, 3=S, 4=W, 5=E
				if($meta <= 1){
					return $meta;
				}
				static $erw = [2 => 5, 5 => 3, 3 => 4, 4 => 2];
				for($i = 0; $i < $steps; ++$i){
					$meta = $erw[$meta] ?? $meta;
				}
				return $meta;

			case "trapdoor":
				// Bedrock 0.15 trapdoor: 0=W, 1=E, 2=N, 3=S, +8 open, +4 top
				$bits = $meta & 0x0C;
				$dir = $meta & 0x03;
				static $tw = [3 => 0, 0 => 2, 2 => 1, 1 => 3]; // S->W->N->E->S
				for($i = 0; $i < $steps; ++$i){
					$dir = $tw[$dir] ?? $dir;
				}
				return $dir | $bits;

			case "torch":
				// 1=E, 2=W, 3=S, 4=N, 5=UP
				static $tch = [1 => 3, 3 => 2, 2 => 4, 4 => 1];
				for($i = 0; $i < $steps; ++$i){
					$meta = $tch[$meta] ?? $meta;
				}
				return $meta;

			case "door_lower":
				// 0=E, 1=S, 2=W, 3=N
				$open = $meta & 0x04;
				$dir = ($meta + $steps) & 0x03;
				return $dir | $open;

			case "vine":
				// Vine bitmask: 1=S, 2=W, 4=N, 8=E -> CW shifts bits S(1)->W(2)->N(4)->E(8)->S(1)
				$v = $meta & 0x0F;
				for($i = 0; $i < $steps; ++$i){
					$v = (($v << 1) | ($v >> 3)) & 0x0F;
				}
				return $v;

			case "bed":
			case "gate":
				// 0=S, 1=W, 2=N, 3=E
				$extra = $meta & 0x0C;
				$dir = ($meta + $steps) & 0x03;
				return $dir | $extra;

			case "lever":
				$pwr = $meta & 0x08;
				$val = $meta & 0x07;
				static $lv = [1 => 3, 3 => 2, 2 => 4, 4 => 1];
				if(isset($lv[$val])){
					for($i = 0; $i < $steps; ++$i){
						$val = $lv[$val];
					}
				}elseif($val === 5 || $val === 6){
					if($steps === 1 || $steps === 3){
						$val = $val === 5 ? 6 : 5;
					}
				}
				return $val | $pwr;

			default:
				return $meta;
		}
	}

	/**
	 * Maps Mojang 1.13-1.21 structure block names & properties to Axiom/MCPE 0.15.10-compatible [id, meta, rotKind].
	 *
	 * @param array<string, string> $props
	 * @return array{0:int,1:int,2:string}
	 */
	public static function mapPaletteBlock(string $name, array $props) : array{
		$short = str_replace("minecraft:", "", $name);

		// Metadata markers (never placed in live world)
		if($short === "jigsaw" || $short === "structure_block" || $short === "structure_void"){
			return [Block::AIR, 0, "skip"];
		}
		if($short === "air" || $short === "cave_air" || $short === "void_air"){
			return [Block::AIR, 0, "none"];
		}

		// Potted flowers -> FlowerPot block
		if(str_starts_with($short, "potted_")){
			return [Block::FLOWER_POT_BLOCK, 1, "none"];
		}
		// Banners
		if(str_ends_with($short, "_wall_banner") || $short === "wall_banner"){
			return [Block::WALL_BANNER, self::horizontalBlockMeta($props["facing"] ?? "north"), "horiz"];
		}
		if(str_ends_with($short, "_banner")){
			return [Block::STANDING_BANNER, 0, "none"];
		}
		// Beds
		if(str_ends_with($short, "_bed")){
			$isHead = ($props["part"] ?? "foot") === "head" ? 8 : 0;
			return [Block::BED_BLOCK, self::bedFacingMeta($props["facing"] ?? "north") | $isHead, "bed"];
		}
		// Carpets
		if(str_ends_with($short, "_carpet")){
			$color = substr($short, 0, -7);
			return [Block::CARPET, self::colorMeta($color), "none"];
		}
		// Wool
		if(str_ends_with($short, "_wool")){
			$color = substr($short, 0, -5);
			return [Block::WOOL, self::colorMeta($color), "none"];
		}
		// Concrete
		if(str_ends_with($short, "_concrete")){
			$color = substr($short, 0, -9);
			return [Block::CONCRETE, self::colorMeta($color), "none"];
		}
		// Terracotta & glazed terracotta -> Stained Clay
		if(str_ends_with($short, "_terracotta")){
			$color = substr($short, 0, -11);
			if(str_ends_with($color, "_glazed")){
				$color = substr($color, 0, -7);
			}
			return [Block::STAINED_CLAY, self::colorMeta($color), "none"];
		}
		// Stained glass & panes
		if(str_ends_with($short, "_stained_glass")){
			$color = substr($short, 0, -14);
			return [Block::STAINED_GLASS, self::colorMeta($color), "none"];
		}

		switch($short){
			// Basic terrain / stone variants
			case "stone":
				return [Block::STONE, 0, "none"];
			case "polished_granite":
				return [Block::STONE, 2, "none"];
			case "polished_diorite":
				return [Block::STONE, 4, "none"];
			case "polished_andesite":
				return [Block::STONE, 6, "none"];
			case "andesite":
				return [Block::STONE, 5, "none"];
			case "polished_deepslate":
				return [Block::CONCRETE, 7, "none"];
			case "lightning_rod":
				return [Block::IRON_BARS, 0, "none"];
			case "cobblestone":
			case "infested_cobblestone":
				return [Block::COBBLESTONE, 0, "none"];
			case "mossy_cobblestone":
				return [Block::MOSSY_COBBLESTONE, 0, "none"];
			case "grass_block":
			case "grass":
				return [Block::GRASS, 0, "none"];
			case "dirt":
				return [Block::DIRT, 0, "none"];
			case "coarse_dirt":
				return [Block::DIRT, 1, "none"];
			case "farmland":
				return [Block::FARMLAND, 4, "none"];
			case "gravel":
				return [Block::GRAVEL, 0, "none"];
			case "sand":
				return [Block::SAND, 0, "none"];
			case "sandstone":
				return [Block::SANDSTONE, 0, "none"];
			case "chiseled_sandstone":
				return [Block::SANDSTONE, 1, "none"];
			case "cut_sandstone":
			case "smooth_sandstone":
				return [Block::SANDSTONE, 2, "none"];
			case "stone_bricks":
			case "infested_stone_bricks":
				return [Block::STONEBRICK, 0, "none"];
			case "mossy_stone_bricks":
			case "infested_mossy_stone_bricks":
				return [Block::STONEBRICK, 1, "none"];
			case "cracked_stone_bricks":
			case "infested_cracked_stone_bricks":
				return [Block::STONEBRICK, 2, "none"];
			case "chiseled_stone_bricks":
			case "infested_chiseled_stone_bricks":
				return [Block::STONEBRICK, 3, "none"];
			case "bricks":
				return [Block::BRICK_BLOCK, 0, "none"];

			// Wood planks (modern + 1.12 legacy 'planks')
			case "planks":
				return [Block::PLANKS, self::woodVariantMeta($props["variant"] ?? "oak"), "none"];
			case "oak_planks":
				return [Block::PLANKS, 0, "none"];
			case "spruce_planks":
				return [Block::PLANKS, 1, "none"];
			case "birch_planks":
				return [Block::PLANKS, 2, "none"];
			case "jungle_planks":
				return [Block::PLANKS, 3, "none"];
			case "acacia_planks":
				return [Block::PLANKS, 4, "none"];
			case "dark_oak_planks":
				return [Block::PLANKS, 5, "none"];

			// Wool (1.12 legacy)
			case "wool":
				return [Block::WOOL, self::colorMeta($props["color"] ?? "white"), "none"];

			// Logs (LOG=17 for oak..jungle, LOG2=162 for acacia/dark_oak)
			case "log":
				$wood = self::woodVariantMeta($props["variant"] ?? "oak");
				$axis = $props["axis"] ?? "y";
				if($wood >= 4){
					return [Block::LOG2, self::axisMeta($axis, $wood - 4), "log"];
				}
				return [Block::LOG, self::axisMeta($axis, $wood), "log"];
			case "oak_log":
			case "stripped_oak_log":
				return [Block::LOG, self::axisMeta($props["axis"] ?? "y", 0), "log"];
			case "spruce_log":
			case "stripped_spruce_log":
				return [Block::LOG, self::axisMeta($props["axis"] ?? "y", 1), "log"];
			case "birch_log":
			case "stripped_birch_log":
				return [Block::LOG, self::axisMeta($props["axis"] ?? "y", 2), "log"];
			case "jungle_log":
			case "stripped_jungle_log":
				return [Block::LOG, self::axisMeta($props["axis"] ?? "y", 3), "log"];
			case "acacia_log":
			case "stripped_acacia_log":
				return [Block::LOG2, self::axisMeta($props["axis"] ?? "y", 0), "log"];
			case "dark_oak_log":
			case "stripped_dark_oak_log":
				return [Block::LOG2, self::axisMeta($props["axis"] ?? "y", 1), "log"];

			// Leaves & foliage
			case "dark_oak_leaves":
				return [Block::LEAVES2, 5, "none"];
			case "oak_leaves":
				return [Block::LEAVES, 4, "none"];
			case "dark_oak_sapling":
				return [Block::SAPLING, 5, "none"];
			case "brown_mushroom":
				return [Block::BROWN_MUSHROOM, 0, "none"];
			case "red_mushroom":
				return [Block::RED_MUSHROOM, 0, "none"];
			case "lily_pad":
				return [Block::WATER_LILY, 0, "none"];
			case "wheat":
				return [Block::WHEAT_BLOCK, 5, "none"];
			case "melon":
				return [Block::MELON_BLOCK, 0, "none"];
			case "carved_pumpkin":
			case "pumpkin":
				return [Block::PUMPKIN, 0, "none"];
			case "attached_melon_stem":
			case "melon_stem":
				return [Block::MELON_STEM, 7, "none"];
			case "attached_pumpkin_stem":
			case "pumpkin_stem":
				return [Block::PUMPKIN_STEM, 7, "none"];
			case "hay_block":
				return [Block::HAY_BALE, 0, "none"];

			// Stairs
			case "oak_stairs":
				return [Block::WOODEN_STAIRS, self::stairsMeta($props), "stairs"];
			case "spruce_stairs":
				return [Block::SPRUCE_STAIRS, self::stairsMeta($props), "stairs"];
			case "birch_stairs":
				return [Block::BIRCH_STAIRS, self::stairsMeta($props), "stairs"];
			case "jungle_stairs":
				return [Block::JUNGLE_STAIRS, self::stairsMeta($props), "stairs"];
			case "acacia_stairs":
				return [Block::ACACIA_STAIRS, self::stairsMeta($props), "stairs"];
			case "dark_oak_stairs":
				return [Block::DARK_OAK_STAIRS, self::stairsMeta($props), "stairs"];
			case "stone_stairs":
			case "cobblestone_stairs":
			case "mossy_cobblestone_stairs":
				return [Block::COBBLESTONE_STAIRS, self::stairsMeta($props), "stairs"];
			case "stone_brick_stairs":
				return [Block::STONE_BRICK_STAIRS, self::stairsMeta($props), "stairs"];
			case "sandstone_stairs":
				return [Block::SANDSTONE_STAIRS, self::stairsMeta($props), "stairs"];
			case "brick_stairs":
				return [Block::BRICK_STAIRS, self::stairsMeta($props), "stairs"];

			// Slabs
			case "oak_slab":
				return self::slabPair(Block::WOODEN_SLAB, Block::DOUBLE_WOODEN_SLAB, 0, $props["type"] ?? "bottom");
			case "spruce_slab":
				return self::slabPair(Block::WOODEN_SLAB, Block::DOUBLE_WOODEN_SLAB, 1, $props["type"] ?? "bottom");
			case "birch_slab":
				return self::slabPair(Block::WOODEN_SLAB, Block::DOUBLE_WOODEN_SLAB, 2, $props["type"] ?? "bottom");
			case "jungle_slab":
				return self::slabPair(Block::WOODEN_SLAB, Block::DOUBLE_WOODEN_SLAB, 3, $props["type"] ?? "bottom");
			case "acacia_slab":
				return self::slabPair(Block::WOODEN_SLAB, Block::DOUBLE_WOODEN_SLAB, 4, $props["type"] ?? "bottom");
			case "dark_oak_slab":
				return self::slabPair(Block::WOODEN_SLAB, Block::DOUBLE_WOODEN_SLAB, 5, $props["type"] ?? "bottom");
			case "double_stone_slab":
				return [Block::DOUBLE_STONE_SLAB, self::legacySlabVariantMeta($props["variant"] ?? "stone"), "none"];
			case "stone_slab":
				if(isset($props["variant"])){
					return self::slabPair(Block::STONE_SLAB, Block::DOUBLE_STONE_SLAB, self::legacySlabVariantMeta($props["variant"]), $props["half"] ?? "bottom");
				}
				return self::slabPair(Block::STONE_SLAB, Block::DOUBLE_STONE_SLAB, 0, $props["type"] ?? "bottom");
			case "smooth_stone_slab":
				return self::slabPair(Block::STONE_SLAB, Block::DOUBLE_STONE_SLAB, 0, $props["type"] ?? "bottom");
			case "sandstone_slab":
				return self::slabPair(Block::STONE_SLAB, Block::DOUBLE_STONE_SLAB, 1, $props["type"] ?? "bottom");
			case "cobblestone_slab":
			case "mossy_cobblestone_slab":
				return self::slabPair(Block::STONE_SLAB, Block::DOUBLE_STONE_SLAB, 3, $props["type"] ?? "bottom");
			case "stone_brick_slab":
				return self::slabPair(Block::STONE_SLAB, Block::DOUBLE_STONE_SLAB, 5, $props["type"] ?? "bottom");

			// Fences, walls, gates, bars, glass
			case "fence":
			case "oak_fence":
				return [Block::FENCE, 0, "none"];
			case "spruce_fence":
				return [Block::FENCE, 1, "none"];
			case "birch_fence":
				return [Block::FENCE, 2, "none"];
			case "jungle_fence":
				return [Block::FENCE, 3, "none"];
			case "acacia_fence":
				return [Block::FENCE, 4, "none"];
			case "dark_oak_fence":
				return [Block::FENCE, 5, "none"];
			case "dark_oak_fence_gate":
				return [Block::DARK_OAK_FENCE_GATE, self::bedFacingMeta($props["facing"] ?? "north"), "gate"];
			case "jungle_fence_gate":
				return [Block::JUNGLE_FENCE_GATE, self::bedFacingMeta($props["facing"] ?? "north"), "gate"];
			case "oak_fence_gate":
				return [Block::FENCE_GATE, self::bedFacingMeta($props["facing"] ?? "north"), "gate"];
			case "cobblestone_wall":
			case "stone_brick_wall":
				return [Block::COBBLESTONE_WALL, 0, "none"];
			case "mossy_cobblestone_wall":
				return [Block::COBBLESTONE_WALL, 1, "none"];
			case "iron_bars":
				return [Block::IRON_BARS, 0, "none"];
			case "glass":
				return [Block::GLASS, 0, "none"];
			case "glass_pane":
				return [Block::GLASS_PANE, 0, "none"];

			// Doors, trapdoors & pressure plates
			case "dark_oak_door":
				return self::doorPair(Block::DARK_OAK_DOOR_BLOCK, $props);
			case "spruce_door":
				return self::doorPair(Block::SPRUCE_DOOR_BLOCK, $props);
			case "jungle_door":
				return self::doorPair(Block::JUNGLE_DOOR_BLOCK, $props);
			case "wooden_door":
			case "oak_door":
				return self::doorPair(Block::OAK_DOOR_BLOCK, $props);
			case "iron_door":
				return self::doorPair(Block::IRON_DOOR_BLOCK, $props);
			case "oak_trapdoor":
			case "spruce_trapdoor":
			case "birch_trapdoor":
			case "jungle_trapdoor":
			case "acacia_trapdoor":
			case "dark_oak_trapdoor":
				return [Block::TRAPDOOR, self::trapdoorMeta($props), "trapdoor"];
			case "wooden_pressure_plate":
			case "oak_pressure_plate":
				return [Block::WOODEN_PRESSURE_PLATE, 0, "none"];

			// Lighting, torches, ladders, vines
			case "torch":
				return [Block::TORCH, 5, "none"];
			case "wall_torch":
				return [Block::TORCH, self::torchFacingMeta($props["facing"] ?? "up"), "torch"];
			case "redstone_torch":
			case "redstone_wall_torch":
				return [Block::REDSTONE_TORCH, isset($props["facing"]) ? self::torchFacingMeta($props["facing"]) : 5, isset($props["facing"]) ? "torch" : "none"];
			case "redstone_wire":
				return [Block::REDSTONE_WIRE, 0, "none"];
			case "lever":
				return [Block::LEVER, self::leverMeta($props), "lever"];
			case "ladder":
				return [Block::LADDER, self::horizontalBlockMeta($props["facing"] ?? "north"), "horiz"];
			case "vine":
				$m = 0;
				if(($props["south"] ?? "false") === "true") $m |= 1;
				if(($props["west"] ?? "false") === "true")  $m |= 2;
				if(($props["north"] ?? "false") === "true") $m |= 4;
				if(($props["east"] ?? "false") === "true")  $m |= 8;
				return [Block::VINE, $m !== 0 ? $m : 1, "vine"];
			case "cobweb":
				return [Block::COBWEB, 0, "none"];

			// Interactive / Tiles / Special blocks
			case "chest":
				return [Block::CHEST, self::horizontalBlockMeta($props["facing"] ?? "north"), "horiz"];
			case "trapped_chest":
				return [Block::TRAPPED_CHEST, self::horizontalBlockMeta($props["facing"] ?? "north"), "horiz"];
			case "furnace":
				return [Block::FURNACE, self::horizontalBlockMeta($props["facing"] ?? "north"), "horiz"];
			case "crafting_table":
				return [Block::CRAFTING_TABLE, 0, "none"];
			case "bookshelf":
				return [Block::BOOKSHELF, 0, "none"];
			case "enchanting_table":
				return [Block::ENCHANTING_TABLE, 0, "none"];
			case "brewing_stand":
				return [Block::BREWING_STAND_BLOCK, 0, "none"];
			case "cauldron":
			case "water_cauldron":
				return [Block::CAULDRON_BLOCK, (int) ($props["level"] ?? 3), "none"];
			case "damaged_anvil":
				return [Block::ANVIL, 8, "none"];
			case "anvil":
				return [Block::ANVIL, 0, "none"];
			case "spawner":
				return [Block::MONSTER_SPAWNER, 0, "none"];
			case "oak_wall_sign":
				return [Block::WALL_SIGN, self::horizontalBlockMeta($props["facing"] ?? "north"), "horiz"];

			// Minerals, Nether, Ocean, Bones
			case "coal_ore":
				return [Block::COAL_ORE, 0, "none"];
			case "gold_block":
				return [Block::GOLD_BLOCK, 0, "none"];
			case "iron_block":
				return [Block::IRON_BLOCK, 0, "none"];
			case "diamond_block":
				return [Block::DIAMOND_BLOCK, 0, "none"];
			case "lapis_block":
				return [Block::LAPIS_BLOCK, 0, "none"];
			case "tnt":
				return [Block::TNT, 0, "none"];
			case "obsidian":
			case "crying_obsidian":
				return [Block::OBSIDIAN, 0, "none"];
			case "netherrack":
				return [Block::NETHERRACK, 0, "none"];
			case "magma_block":
				return [Block::MAGMA, 0, "none"];
			case "ice":
				return [Block::ICE, 0, "none"];
			case "snow_block":
				return [Block::SNOW_BLOCK, 0, "none"];
			case "prismarine":
				return [Block::PRISMARINE, 0, "none"];
			case "sea_lantern":
				return [Block::SEA_LANTERN, 0, "none"];
			case "bone_block":
				return [Block::BONE_BLOCK, self::axisMeta($props["axis"] ?? "y", 0), "pillar"];
			case "purpur_block":
				return [Block::PURPUR_BLOCK, 0, "none"];
			case "purpur_pillar":
				return [Block::PURPUR_BLOCK, self::axisMeta($props["axis"] ?? "y", 2), "pillar"];
			case "purpur_stairs":
				return [Block::PURPUR_STAIRS, self::stairsMeta($props), "stairs"];
			case "purpur_slab":
				return self::slabPair(Block::STONE_SLAB2, Block::DOUBLE_STONE_SLAB2, 1, $props["type"] ?? "bottom");
			case "end_stone_bricks":
				return [Block::END_BRICKS, 0, "none"];
			case "end_rod":
				$f = $props["facing"] ?? "up";
				$em = match($f){
					"down" => 0,
					"up" => 1,
					"north" => 2,
					"south" => 3,
					"west" => 4,
					"east" => 5,
					default => 1
				};
				return [Block::END_ROD, $em, "end_rod"];
			case "ender_chest":
				return [Block::ENDER_CHEST, self::horizontalBlockMeta($props["facing"] ?? "north"), "horiz"];
			case "dragon_wall_head":
				return [Block::SKULL_BLOCK, self::horizontalBlockMeta($props["facing"] ?? "north"), "horiz"];
			case "nether_bricks":
			case "chiseled_nether_bricks":
			case "cracked_nether_bricks":
			case "blackstone":
			case "polished_blackstone":
			case "polished_blackstone_bricks":
			case "cracked_polished_blackstone_bricks":
				return [Block::NETHER_BRICK_BLOCK, 0, "none"];
			case "red_nether_bricks":
			case "chiseled_polished_blackstone":
				return [Block::RED_NETHER_BRICK, 0, "none"];
			case "nether_brick_stairs":
			case "blackstone_stairs":
			case "polished_blackstone_stairs":
			case "polished_blackstone_brick_stairs":
				return [Block::NETHER_BRICK_STAIRS, self::stairsMeta($props), "stairs"];
			case "nether_brick_slab":
			case "blackstone_slab":
			case "polished_blackstone_slab":
			case "polished_blackstone_brick_slab":
				return self::slabPair(Block::STONE_SLAB, Block::DOUBLE_STONE_SLAB, 6, $props["type"] ?? "bottom");
			case "nether_brick_fence":
			case "blackstone_wall":
			case "polished_blackstone_wall":
			case "polished_blackstone_brick_wall":
				return [Block::NETHER_BRICK_FENCE, 0, "none"];
			case "gilded_blackstone":
				return [Block::GOLD_ORE, 0, "none"];
			case "basalt":
				return [Block::STONEBRICK, 2, "none"];
			case "polished_basalt":
				return [Block::STONEBRICK, 0, "none"];
			case "soul_sand":
				return [Block::SOUL_SAND, 0, "none"];
			case "nether_wart":
				return [Block::NETHER_WART_PLANT, 3, "none"];
			case "nether_wart_block":
				return [Block::NETHER_WART_BLOCK, 0, "none"];
			case "glowstone":
				return [Block::GLOWSTONE, 0, "none"];
			case "quartz_block":
			case "smooth_quartz":
				return [Block::QUARTZ_BLOCK, 0, "none"];
			case "smooth_quartz_slab":
			case "quartz_slab":
				return self::slabPair(Block::STONE_SLAB, Block::DOUBLE_STONE_SLAB, 7, $props["type"] ?? "bottom");
			case "chain":
				return [Block::IRON_BARS, 0, "none"];
			case "lantern":
			case "soul_lantern":
				return [Block::TORCH, 5, "none"];
			case "fire":
				return [Block::FIRE, 0, "none"];
			case "rail":
				return [Block::RAIL, 0, "none"];
			case "water":
				return [Block::STILL_WATER, 0, "none"];
			case "lava":
				return [Block::STILL_LAVA, 0, "none"];

			default:
				return [Block::AIR, 0, "none"];
		}
	}

	/**
	 * @return array{0:int,1:int,2:string}
	 */
	private static function slabPair(int $singleId, int $doubleId, int $typeMeta, string $typeProp) : array{
		if($typeProp === "double"){
			return [$doubleId, $typeMeta, "none"];
		}
		$meta = $typeMeta | ($typeProp === "top" ? 8 : 0);
		return [$singleId, $meta, "none"];
	}

	/**
	 * @param array<string, string> $props
	 * @return array{0:int,1:int,2:string}
	 */
	private static function doorPair(int $doorId, array $props) : array{
		if(($props["half"] ?? "lower") === "upper"){
			$meta = 8 | (($props["hinge"] ?? "left") === "right" ? 1 : 0);
			return [$doorId, $meta, "none"];
		}
		static $map = ["east" => 0, "south" => 1, "west" => 2, "north" => 3];
		$meta = $map[$props["facing"] ?? "north"] ?? 3;
		if(($props["open"] ?? "false") === "true"){
			$meta |= 4;
		}
		return [$doorId, $meta, "door_lower"];
	}

	/**
	 * @param array<string, string> $props
	 */
	private static function trapdoorMeta(array $props) : int{
		static $map = ["west" => 0, "east" => 1, "north" => 2, "south" => 3];
		$meta = $map[$props["facing"] ?? "north"] ?? 2;
		if(($props["half"] ?? "bottom") === "top"){
			$meta |= 4;
		}
		if(($props["open"] ?? "false") === "true"){
			$meta |= 8;
		}
		return $meta;
	}

	/**
	 * @param array<string, string> $props
	 */
	private static function leverMeta(array $props) : int{
		$face = $props["face"] ?? "wall";
		$facing = $props["facing"] ?? "north";
		$val = 5;
		if($face === "wall"){
			static $w = ["east" => 1, "west" => 2, "south" => 3, "north" => 4];
			$val = $w[$facing] ?? 1;
		}elseif($face === "floor"){
			$val = ($facing === "east" || $facing === "west") ? 6 : 5;
		}else{
			$val = ($facing === "east" || $facing === "west") ? 0 : 7;
		}
		if(($props["powered"] ?? "false") === "true"){
			$val |= 8;
		}
		return $val;
	}

	private static function axisMeta(string $axis, int $variant) : int{
		if($axis === "x"){
			return $variant | 4;
		}
		if($axis === "z"){
			return $variant | 8;
		}
		return $variant;
	}

	/**
	 * @param array<string, string> $props
	 */
	private static function stairsMeta(array $props) : int{
		static $dir = ["east" => 0, "west" => 1, "south" => 2, "north" => 3];
		$meta = $dir[$props["facing"] ?? "north"] ?? 3;
		if(($props["half"] ?? "bottom") === "top"){
			$meta |= 4;
		}
		return $meta;
	}

	private static function horizontalBlockMeta(string $facing) : int{
		static $m = ["north" => 2, "south" => 3, "west" => 4, "east" => 5];
		return $m[$facing] ?? 2;
	}

	private static function torchFacingMeta(string $facing) : int{
		static $m = ["east" => 1, "west" => 2, "south" => 3, "north" => 4];
		return $m[$facing] ?? 5;
	}

	private static function bedFacingMeta(string $facing) : int{
		static $m = ["south" => 0, "west" => 1, "north" => 2, "east" => 3];
		return $m[$facing] ?? 0;
	}

	private static function colorMeta(string $color) : int{
		static $colors = [
			"white" => 0, "orange" => 1, "magenta" => 2, "light_blue" => 3,
			"yellow" => 4, "lime" => 5, "pink" => 6, "gray" => 7,
			"light_gray" => 8, "silver" => 8, "cyan" => 9, "purple" => 10,
			"blue" => 11, "brown" => 12, "green" => 13, "red" => 14, "black" => 15,
		];
		return $colors[$color] ?? 0;
	}

	private static function woodVariantMeta(string $variant) : int{
		static $woods = [
			"oak" => 0, "spruce" => 1, "birch" => 2, "jungle" => 3,
			"acacia" => 4, "dark_oak" => 5,
		];
		return $woods[$variant] ?? 0;
	}

	private static function legacySlabVariantMeta(string $variant) : int{
		static $slabs = [
			"stone" => 0, "sandstone" => 1, "wood_old" => 2, "cobblestone" => 3,
			"brick" => 4, "stone_brick" => 5, "nether_brick" => 6, "quartz" => 7,
		];
		return $slabs[$variant] ?? 0;
	}
}
