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
		0 => 41, 1 => 21, 2 => 21, 3 => 39, 4 => 0, 5 => 22, 6 => 10, 7 => 5, 8 => 8, 9 => 6,
		10 => 9, 11 => 31, 12 => 1, 13 => 7, 14 => 38, 15 => 16, 16 => 36, 17 => 27,
		18 => 14, 19 => 42, 20 => 18, 21 => 3, 22 => 30, 23 => 2, 24 => 29, 25 => 24,
		26 => 11, 27 => 32, 28 => 25, 29 => 12, 30 => 33, 31 => 28, 32 => 15, 33 => 35,
		34 => 43, 35 => 19,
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
