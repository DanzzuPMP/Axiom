<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace Axiom\Java\Registry;

use Axiom\Java\Protocol\JavaProtocol;
use pocketmine\item\Item;
use pocketmine\item\ItemFactory;
use function array_flip;
use function dirname;
use function file_get_contents;
use function is_array;
use function json_decode;

final class JavaMappings{

	/** @var array<int, int> */
	private const LEGACY_TO_JAVA_POTION_1214 = [
		0 => 0, 1 => 1, 2 => 1, 3 => 2, 4 => 3, 5 => 4, 6 => 5, 7 => 6, 8 => 7, 9 => 8,
		10 => 9, 11 => 10, 12 => 11, 13 => 12, 14 => 13, 15 => 14, 16 => 15, 17 => 16,
		18 => 17, 19 => 22, 20 => 23, 21 => 24, 22 => 25, 23 => 26, 24 => 27, 25 => 28,
		26 => 29, 27 => 30, 28 => 31, 29 => 32, 30 => 33, 31 => 34, 32 => 35, 33 => 36,
		34 => 37, 35 => 38,
	];

	/** @var array<string, int> */
	private const DAMAGE_TYPES_1214 = [
		"minecraft:arrow" => 0,
		"minecraft:cactus" => 2,
		"minecraft:drown" => 6,
		"minecraft:explosion" => 9,
		"minecraft:fall" => 10,
		"minecraft:generic" => 18,
		"minecraft:generic_kill" => 19,
		"minecraft:in_fire" => 21,
		"minecraft:in_wall" => 22,
		"minecraft:lava" => 24,
		"minecraft:magic" => 27,
		"minecraft:mob_attack" => 28,
		"minecraft:on_fire" => 31,
		"minecraft:out_of_world" => 32,
		"minecraft:player_attack" => 34,
		"minecraft:player_explosion" => 35,
		"minecraft:starve" => 39,
		"minecraft:thrown" => 43,
	];

	/** @var array<int, array<string, mixed>> */
	private static array $cache = [];

	private static function normalizeProtocol(int $protocol) : int{
		return match($protocol){
			JavaProtocol::PROTOCOL_1_21_4 => JavaProtocol::PROTOCOL_1_21_4,
			JavaProtocol::PROTOCOL_26_1 => JavaProtocol::PROTOCOL_26_1,
			JavaProtocol::PROTOCOL_26_2 => JavaProtocol::PROTOCOL_26_2,
			JavaProtocol::PROTOCOL_26_3 => JavaProtocol::PROTOCOL_26_3,
			default => JavaProtocol::LATEST_PROTOCOL,
		};
	}

	/**
	 * @return array<string, mixed>
	 */
	private static function data(int $protocol) : array{
		$proto = self::normalizeProtocol($protocol);
		if(isset(self::$cache[$proto])){
			return self::$cache[$proto];
		}

		$fileName = $proto === JavaProtocol::PROTOCOL_1_21_4
			? "mappings_1214.json"
			: "mappings_" . $proto . ".json";
		$path = dirname(__DIR__) . "/data/" . $fileName;
		$raw = file_get_contents($path);
		$decoded = is_string($raw) ? json_decode($raw, true) : null;
		if(!is_array($decoded)){
			$decoded = [];
		}

		if($proto === JavaProtocol::PROTOCOL_1_21_4){
			$decoded["fluidStateSet"] = [];
			$decoded["tippedArrowItemId"] = 1212;
			$decoded["potions"] = self::LEGACY_TO_JAVA_POTION_1214;
			$decoded["itemEntityId"] = 68;
			$decoded["playerEntityId"] = 147;
			$decoded["damageTypes"] = self::DAMAGE_TYPES_1214;
			$decoded["worldClocks"] = [];
		}else{
			$fluidStates = $decoded["fluidStates"] ?? [];
			$decoded["fluidStateSet"] = is_array($fluidStates) ? array_flip($fluidStates) : [];
			$potions = [];
			foreach(($decoded["potions"] ?? []) as $meta => $pid){
				$potions[(int) $meta] = (int) $pid;
			}
			$decoded["potions"] = $potions;
		}
		$potionsRev = [];
		foreach($decoded["potions"] as $meta => $pid){
			if((int) $meta === 2){
				continue;
			}
			$potionsRev[(int) $pid] = (int) $meta;
		}
		$decoded["potionsRev"] = $potionsRev;

		self::$cache[$proto] = $decoded;
		return self::$cache[$proto];
	}

	public static function blockToJavaState(int $protocol, int $id, int $meta) : int{
		$blocks = self::data($protocol)["blocks"] ?? [];
		$key = $id . ":" . $meta;
		if(isset($blocks[$key])){
			return (int) $blocks[$key];
		}
		if($id === 90 && ($meta === 2 || $meta === 3) && isset($blocks["90:0"])){
			// nether_portal[axis=z] immediately follows nether_portal[axis=x] in Java block states
			return ((int) $blocks["90:0"]) + 1;
		}
		if($id === 93 || $id === 94){
			// repeater (64 states) sits directly between cake[bites=0..6] and white_stained_glass across 1.21.4-26.3
			$cakeBase = isset($blocks["92:0"]) ? (int) $blocks["92:0"] : null;
			$glassBase = isset($blocks["241:0"]) ? (int) $blocks["241:0"] : null;
			if($cakeBase !== null && $glassBase !== null && ($glassBase - $cakeBase) === 71){
				static $repeaterFacing = [0 => 1, 1 => 2, 2 => 0, 3 => 3]; // south, west, north, east
				$facingIdx = $repeaterFacing[$meta & 3];
				$delayIdx = ($meta >> 2) & 3;
				return $cakeBase + 7 + ($facingIdx * 16) + ($delayIdx * 4) + 2 + ($id === 94 ? 0 : 1);
			}
			return isset($blocks[$id === 94 ? "76:0" : "75:0"]) ? (int) $blocks[$id === 94 ? "76:0" : "75:0"] : 0;
		}
		if($id === 51 && isset($blocks["50:0"], $blocks["52:0"]) && ((int) $blocks["52:0"] - (int) $blocks["50:0"]) === 518){
			// fire starts right after torch+wall_torch (5 states), all side booleans false = +31
			return (int) $blocks["50:0"] + 5 + (($meta & 0x0f) * 32) + 31;
		}
		if($id === 124 && isset($blocks["123:0"], $blocks["122:0"]) && ((int) $blocks["123:0"] - (int) $blocks["122:0"]) === 2){
			// redstone_lamp[lit=true] immediately precedes redstone_lamp[lit=false]
			return ((int) $blocks["123:0"]) - 1;
		}
		if($id === 178 && isset($blocks["151:0"], $blocks["152:0"]) && ((int) $blocks["152:0"] - (int) $blocks["151:0"]) === 16){
			// daylight_detector[inverted=true] (16 power states) immediately precedes inverted=false
			return (int) $blocks["151:0"] - 16 + ($meta & 0x0f);
		}
		if($id === 155 && isset($blocks["155:2"], $blocks["155:1"]) && ((int) $blocks["155:2"] - (int) $blocks["155:1"]) === 2){
			if(($meta & 12) === 4){
				return ((int) $blocks["155:2"]) - 1; // quartz_pillar[axis=x]
			}
			if(($meta & 12) === 8){
				return ((int) $blocks["155:2"]) + 1; // quartz_pillar[axis=z]
			}
		}
		if($id === 201){
			if(($meta & 12) === 4 && isset($blocks["201:4"])){
				return (int) $blocks["201:4"]; // purpur_pillar[axis=x]
			}
			if(($meta & 12) === 8 && isset($blocks["201:8"])){
				return (int) $blocks["201:8"]; // purpur_pillar[axis=z]
			}
		}
		if($id === 216 && isset($blocks["216:0"], $blocks["215:0"]) && ((int) $blocks["216:0"] - (int) $blocks["215:0"]) === 2){
			if(($meta & 12) === 4){
				return ((int) $blocks["216:0"]) - 1; // bone_block[axis=x]
			}
			if(($meta & 12) === 8){
				return ((int) $blocks["216:0"]) + 1; // bone_block[axis=z]
			}
		}
		if($id === 181 || $id === 182){
			$variant = $meta & 7;
			if($variant === 1 && isset($blocks["201:0"])){
				return (int) $blocks["201:0"]; // purpur_slab / double_purpur_slab -> purpur_block (never red sandstone)
			}
			if(($variant === 2 || $variant === 3 || $variant === 4) && isset($blocks["168:0"])){
				return (int) $blocks["168:0"]; // prismarine slabs -> prismarine
			}
			if($variant === 5 && isset($blocks["48:0"])){
				return (int) $blocks["48:0"]; // mossy cobblestone slab
			}
			if($variant === 6 && isset($blocks["24:2"])){
				return (int) $blocks["24:2"]; // smooth sandstone slab
			}
			if($variant === 7 && isset($blocks["215:0"])){
				return (int) $blocks["215:0"]; // red nether brick slab
			}
		}
		if($id === 66 && isset($blocks["66:0"])){
			// rail[shape=0..9,waterlogged=true/false] -> even waterlogged=false states start at 66:0
			$shape = ($meta >= 0 && $meta <= 9) ? $meta : 0;
			return ((int) $blocks["66:0"]) + ($shape * 2);
		}
		if(($id === 27 || $id === 28) && isset($blocks["30:0"])){
			// powered_rail (-60) and detector_rail (-36) directly precede sticky_piston+cobweb across 1.21.4-26.3
			$cobweb = (int) $blocks["30:0"];
			$base = $cobweb - ($id === 27 ? 60 : 36);
			$shape = ($meta & 0x07) <= 5 ? ($meta & 0x07) : 0;
			$powered = ($meta & 0x08) !== 0;
			return $base + ($powered ? 0 : 12) + ($shape * 2) + 1;
		}
		if($id === 126 && isset($blocks["159:0"])){
			// activator_rail (24 states) + dropper (12 states) directly precede white_terracotta (159:0)
			$base = ((int) $blocks["159:0"]) - 36;
			$shape = ($meta & 0x07) <= 5 ? ($meta & 0x07) : 0;
			$powered = ($meta & 0x08) !== 0;
			return $base + ($powered ? 0 : 12) + ($shape * 2) + 1;
		}
		if(($id === 70 || $id === 72) && ($meta & 1) !== 0 && isset($blocks[$id . ":0"])){
			// pressure_plate[powered=true] immediately precedes powered=false
			return ((int) $blocks[$id . ":0"]) - 1;
		}
		if(($id === 147 || $id === 148) && $meta > 0 && isset($blocks[$id . ":0"])){
			// weighted pressure plates encode power=0..15 contiguously from meta=0
			return ((int) $blocks[$id . ":0"]) + ($meta > 15 ? 15 : $meta);
		}
		if($id === 244){
			// Bedrock beetroot grows 0..7 while Java beetroots have age 0..3.
			$javaAge = $meta >= 7 ? 3 : ($meta >> 1);
			$mappedKey = "244:" . $javaAge;
			if(isset($blocks[$mappedKey])){
				return (int) $blocks[$mappedKey];
			}
		}
		$fallback = $id . ":0";
		return isset($blocks[$fallback]) ? (int) $blocks[$fallback] : 0;
	}

	/**
	 * @return array{0: int, 1: int}
	 */
	public static function javaStateToLegacy(int $protocol, int $javaStateId) : array{
		$rev = self::data($protocol)["javaStateToLegacy"] ?? [];
		$k = (string) $javaStateId;
		if(isset($rev[$k])){
			$packed = (int) $rev[$k];
			return [$packed >> 4, $packed & 0x0f];
		}
		return [0, 0];
	}

	public static function isFluidState(int $protocol, int $javaStateId) : bool{
		$set = self::data($protocol)["fluidStateSet"] ?? [];
		return isset($set[$javaStateId]);
	}

	public static function legacyMetaToJavaPotion(int $protocol, int $meta) : ?int{
		$potions = self::data($protocol)["potions"] ?? [];
		return $potions[$meta] ?? null;
	}

	public static function javaPotionToLegacyMeta(int $protocol, int $javaPotionId) : ?int{
		$rev = self::data($protocol)["potionsRev"] ?? [];
		if(!isset($rev[$javaPotionId])){
			return null;
		}
		return (int) $rev[$javaPotionId];
	}

	public static function tippedArrowItemId(int $protocol) : int{
		return (int) (self::data($protocol)["tippedArrowItemId"] ?? 1212);
	}

	public static function itemToJavaId(int $protocol, Item $item) : int{
		if($item->isNull() || $item->getId() === Item::AIR){
			return 0;
		}
		$data = self::data($protocol);
		$id = $item->getId();
		$meta = $item->getDamage();
		if($id === Item::ARROW && $meta > 0){
			return (int) ($data["tippedArrowItemId"] ?? 1212);
		}
		$items = $data["items"] ?? [];
		$key = $id . ":" . $meta;
		if(isset($items[$key])){
			return (int) $items[$key];
		}
		$fallback = $id . ":0";
		return isset($items[$fallback]) ? (int) $items[$fallback] : 0;
	}

	public static function javaIdToItem(int $protocol, int $javaItemId, int $count = 1, int $damage = 0, int $potionId = -1) : Item{
		if($javaItemId <= 0 || $count <= 0){
			return ItemFactory::get(Item::AIR, 0, 0);
		}
		$data = self::data($protocol);
		$tippedArrowId = (int) ($data["tippedArrowItemId"] ?? 1212);
		if($javaItemId === $tippedArrowId){
			$potionMeta = $potionId >= 0 ? self::javaPotionToLegacyMeta($protocol, $potionId) : 0;
			if($potionMeta === null || $potionMeta < 5){
				return ItemFactory::get(Item::AIR, 0, 0);
			}
			$item = ItemFactory::get(Item::ARROW, $potionMeta + 1, $count);
			return ItemFactory::isAllowedItemIn015($item) ? $item : ItemFactory::get(Item::AIR, 0, 0);
		}

		$rev = $data["javaItemToLegacy"] ?? [];
		$key = (string) $javaItemId;
		if(!isset($rev[$key]) || !is_array($rev[$key])){
			return ItemFactory::get(Item::AIR, 0, 0);
		}
		[$legacyId, $legacyMeta] = $rev[$key];
		$legacyId = (int) $legacyId;
		$effectiveMeta = $damage > 0 ? $damage : (int) $legacyMeta;
		if($legacyId === Item::POTION || $legacyId === Item::SPLASH_POTION){
			if($potionId >= 0){
				$potionMeta = self::javaPotionToLegacyMeta($protocol, $potionId);
				if($potionMeta === null){
					return ItemFactory::get(Item::AIR, 0, 0);
				}
				$effectiveMeta = $potionMeta;
			}else{
				$effectiveMeta = 0;
			}
		}
		$item = ItemFactory::get($legacyId, $effectiveMeta, $count);
		if(!ItemFactory::isAllowedItemIn015($item)){
			return ItemFactory::get(Item::AIR, 0, 0);
		}
		return $item;
	}

	public static function entityToJavaType(int $protocol, int $legacyNetworkId) : ?int{
		$entities = self::data($protocol)["entities"] ?? [];
		$key = (string) $legacyNetworkId;
		return isset($entities[$key]) ? (int) $entities[$key] : null;
	}

	public static function itemEntityJavaType(int $protocol) : int{
		return (int) (self::data($protocol)["itemEntityId"] ?? 68);
	}

	public static function playerEntityJavaType(int $protocol) : int{
		return (int) (self::data($protocol)["playerEntityId"] ?? 148);
	}

	public static function effectToJavaId(int $protocol, int $axiomEffectId) : ?int{
		$effects = self::data($protocol)["effects"] ?? [];
		$key = (string) $axiomEffectId;
		return isset($effects[$key]) ? (int) $effects[$key] : null;
	}

	public static function soundToJavaId(int $protocol, string $soundName) : ?int{
		$sounds = self::data($protocol)["sounds"] ?? [];
		return isset($sounds[$soundName]) ? (int) $sounds[$soundName] : null;
	}

	public static function biomeToJavaId(int $protocol, int $peBiomeId) : int{
		$data = self::data($protocol);
		$biomes = $data["biomes"] ?? [];
		$key = (string) $peBiomeId;
		if(isset($biomes[$key])){
			return (int) $biomes[$key];
		}
		return (int) ($data["defaultPlainsBiomeId"] ?? 40);
	}

	public static function damageTypeToJavaId(int $protocol, string $damageTypeName) : int{
		$dmgs = self::data($protocol)["damageTypes"] ?? [];
		if(isset($dmgs[$damageTypeName])){
			return (int) $dmgs[$damageTypeName];
		}
		return (int) ($dmgs["minecraft:generic"] ?? 18);
	}

	public static function worldClockId(int $protocol, string $clockName = "minecraft:overworld") : int{
		$clocks = self::data($protocol)["worldClocks"] ?? [];
		return (int) ($clocks[$clockName] ?? 0);
	}
}
