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

	public static function itemToJavaId(Item $item) : int{
		if($item->isNull() || $item->getId() === 0){
			return 0;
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
	public static function javaIdToItem(int $javaItemId, int $count = 1, int $damage = 0) : Item{
		if($javaItemId <= 0 || $count <= 0){
			return ItemFactory::get(Item::AIR, 0, 0);
		}
		$rev = self::data()["javaItemToLegacy"];
		$k = (string) $javaItemId;
		if(!isset($rev[$k])){
			return ItemFactory::get(Item::AIR, 0, 0);
		}
		[$legacyId, $legacyMeta] = $rev[$k];
		$effectiveMeta = $damage > 0 ? $damage : (int) $legacyMeta;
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
