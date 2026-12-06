<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace Axiom\Java\Registry;

use pocketmine\item\Item;
use pocketmine\item\ItemFactory;
use RuntimeException;
use function dirname;
use function file_get_contents;
use function is_array;
use function json_decode;

final class Mappings1214{

	/** @var array<string, mixed>|null */
	private static ?array $data = null;

	/**
	 * @return array<string, mixed>
	 */
	private static function data() : array{
		if(self::$data === null){
			$path = dirname(__DIR__) . "/data/mappings_1214.json";
			$raw = @file_get_contents($path);
			$decoded = is_string($raw) ? json_decode($raw, true) : null;
			if(!is_array($decoded)){
				throw new RuntimeException("Failed to load Java 1.21.4 mappings_1214.json");
			}
			self::$data = $decoded;
		}
		return self::$data;
	}

	public static function blockToJavaState(int $id, int $meta) : int{
		$blocks = self::data()["blocks"];
		$key = $id . ":" . $meta;
		if(isset($blocks[$key])){
			return (int) $blocks[$key];
		}
		$fallback = $id . ":0";
		return isset($blocks[$fallback]) ? (int) $blocks[$fallback] : 0;
	}

	/**
	 * @return array{0: int, 1: int}
	 */
	public static function javaStateToLegacy(int $javaStateId) : array{
		$rev = self::data()["javaStateToLegacy"];
		$k = (string) $javaStateId;
		if(isset($rev[$k])){
			$packed = (int) $rev[$k];
			return [$packed >> 4, $packed & 0x0f];
		}
		return [0, 0];
	}

	private const JAVA_TIPPED_ARROW_ID = 1212;

	/** @var array<int, int> Axiom Potion meta -> Java 1.21.4 potion registry index */
	private const LEGACY_TO_JAVA_POTION = [
		0 => 0,   // water
		1 => 1,   // mundane
		2 => 1,   // long_mundane -> mundane
		3 => 2,   // thick
		4 => 3,   // awkward
		5 => 4,   // night_vision
		6 => 5,   // long_night_vision
		7 => 6,   // invisibility
		8 => 7,   // long_invisibility
		9 => 8,   // leaping
		10 => 9,  // long_leaping
		11 => 10, // strong_leaping
		12 => 11, // fire_resistance
		13 => 12, // long_fire_resistance
		14 => 13, // swiftness
		15 => 14, // long_swiftness
		16 => 15, // strong_swiftness
		17 => 16, // slowness
		18 => 17, // long_slowness
		19 => 22, // water_breathing
		20 => 23, // long_water_breathing
		21 => 24, // healing
		22 => 25, // strong_healing
		23 => 26, // harming
		24 => 27, // strong_harming
		25 => 28, // poison
		26 => 29, // long_poison
		27 => 30, // strong_poison
		28 => 31, // regeneration
		29 => 32, // long_regeneration
		30 => 33, // strong_regeneration
		31 => 34, // strength
		32 => 35, // long_strength
		33 => 36, // strong_strength
		34 => 37, // weakness
		35 => 38, // long_weakness
	];

	/** @var array<int, int>|null */
	private static ?array $javaToLegacyPotion = null;

	public static function legacyMetaToJavaPotion(int $meta) : ?int{
		return self::LEGACY_TO_JAVA_POTION[$meta] ?? null;
	}

	public static function javaPotionToLegacyMeta(int $javaPotionId) : ?int{
		if(self::$javaToLegacyPotion === null){
			self::$javaToLegacyPotion = [];
			foreach(self::LEGACY_TO_JAVA_POTION as $legacyMeta => $jId){
				if($legacyMeta === 2){
					continue;
				}
				self::$javaToLegacyPotion[$jId] = $legacyMeta;
			}
		}
		return self::$javaToLegacyPotion[$javaPotionId] ?? null;
	}

	public static function itemToJavaId(Item $item) : int{
		if($item->isNull() || $item->getId() === 0){
			return 0;
		}
		if($item->getId() === Item::ARROW && $item->getDamage() >= 6 && self::legacyMetaToJavaPotion($item->getDamage() - 1) !== null){
			return self::JAVA_TIPPED_ARROW_ID;
		}
		$items = self::data()["items"];
		$id = $item->getId();
		$meta = $item->getDamage();
		$key = $id . ":" . $meta;
		if(isset($items[$key])){
			return (int) $items[$key];
		}
		$fallback = $id . ":0";
		if(isset($items[$fallback])){
			return (int) $items[$fallback];
		}
		return 0;
	}

	/**
	 * Converts a Java 1.21.4 item ID to an Axiom 0.15.10-compliant Item instance.
	 */
	public static function javaIdToItem(int $javaItemId, int $count = 1, int $damage = 0, int $potionId = -1) : Item{
		if($javaItemId <= 0 || $count <= 0){
			return ItemFactory::get(Item::AIR, 0, 0);
		}
		if($javaItemId === self::JAVA_TIPPED_ARROW_ID){
			$potionMeta = $potionId >= 0 ? self::javaPotionToLegacyMeta($potionId) : 0;
			if($potionMeta === null || $potionMeta < 5){
				return ItemFactory::get(Item::AIR, 0, 0);
			}
			$item = ItemFactory::get(Item::ARROW, $potionMeta + 1, $count);
			return ItemFactory::isAllowedItemIn015($item) ? $item : ItemFactory::get(Item::AIR, 0, 0);
		}
		$rev = self::data()["javaItemToLegacy"];
		$k = (string) $javaItemId;
		if(!isset($rev[$k])){
			return ItemFactory::get(Item::AIR, 0, 0);
		}
		[$legacyId, $legacyMeta] = $rev[$k];
		$effectiveMeta = $damage > 0 ? $damage : (int) $legacyMeta;
		if((int) $legacyId === Item::POTION || (int) $legacyId === Item::SPLASH_POTION){
			if($potionId >= 0){
				$potionMeta = self::javaPotionToLegacyMeta($potionId);
				if($potionMeta === null){
					return ItemFactory::get(Item::AIR, 0, 0);
				}
				$effectiveMeta = $potionMeta;
			}else{
				$effectiveMeta = 0;
			}
		}
		$item = ItemFactory::get((int) $legacyId, $effectiveMeta, $count);
		if(!ItemFactory::isAllowedItemIn015($item)){
			return ItemFactory::get(Item::AIR, 0, 0);
		}
		return $item;
	}

	public static function entityToJavaType(int $legacyNetworkId) : ?int{
		$entities = self::data()["entities"];
		$k = (string) $legacyNetworkId;
		return isset($entities[$k]) ? (int) $entities[$k] : null;
	}

	public static function effectToJavaId(int $axiomEffectId) : ?int{
		$effects = self::data()["effects"];
		$k = (string) $axiomEffectId;
		return isset($effects[$k]) ? (int) $effects[$k] : null;
	}

	public static function soundToJavaId(string $soundName) : ?int{
		$sounds = self::data()["sounds"];
		return isset($sounds[$soundName]) ? (int) $sounds[$soundName] : null;
	}

	public static function biomeToJavaId(int $peBiomeId) : int{
		$d = self::data();
		$k = (string) $peBiomeId;
		if(isset($d["biomes"][$k])){
			return (int) $d["biomes"][$k];
		}
		return (int) ($d["defaultPlainsBiomeId"] ?? 40);
	}
}
