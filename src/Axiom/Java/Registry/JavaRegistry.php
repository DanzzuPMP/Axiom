<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace Axiom\Java\Registry;

use Axiom\Java\Network\JavaBinaryStream;
use Axiom\Java\Protocol\JavaProtocol;
use pocketmine\nbt\tag\ByteTag;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\FloatTag;
use pocketmine\nbt\tag\IntTag;
use pocketmine\nbt\tag\ListTag;
use pocketmine\nbt\tag\StringTag;
use function array_keys;
use function count;
use function dirname;
use function file_get_contents;
use function is_array;
use function is_bool;
use function is_float;
use function is_int;
use function is_string;
use function json_decode;
use function range;

final class JavaRegistry{

	/** @var array<int, array<string, mixed>> */
	private static array $registriesCache = [];

	/** @var array<int, array<string, mixed>> */
	private static array $tagsCache = [];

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
	private static function getRegistryData(int $protocol) : array{
		$proto = self::normalizeProtocol($protocol);
		if(isset(self::$registriesCache[$proto])){
			return self::$registriesCache[$proto];
		}
		if($proto === JavaProtocol::PROTOCOL_1_21_4){
			self::$registriesCache[$proto] = ["registries" => Registry1214::getRegistries(), "dimensionDefinitions" => []];
			return self::$registriesCache[$proto];
		}
		$raw = file_get_contents(dirname(__DIR__) . "/data/registries_" . $proto . ".json");
		$decoded = is_string($raw) ? json_decode($raw, true) : null;
		self::$registriesCache[$proto] = is_array($decoded) ? $decoded : ["registries" => [], "dimensionDefinitions" => []];
		return self::$registriesCache[$proto];
	}

	/**
	 * @return array<string, array<string, int[]>>
	 */
	public static function getTags(int $protocol) : array{
		$proto = self::normalizeProtocol($protocol);
		if($proto === JavaProtocol::PROTOCOL_1_21_4){
			return Registry1214::getTags();
		}
		if(isset(self::$tagsCache[$proto])){
			return self::$tagsCache[$proto];
		}
		$raw = file_get_contents(dirname(__DIR__) . "/data/tags_" . $proto . ".json");
		$decoded = is_string($raw) ? json_decode($raw, true) : null;
		self::$tagsCache[$proto] = is_array($decoded) ? $decoded : [];
		return self::$tagsCache[$proto];
	}

	public static function buildKnownPacksPayload(int $protocol) : string{
		$stream = new JavaBinaryStream();
		$stream->writeVarInt(1);
		$stream->writeString("minecraft");
		$stream->writeString("core");
		$stream->writeString(JavaProtocol::versionName($protocol));
		return $stream->getBuffer();
	}

	public static function buildFeatureFlagsPayload(int $protocol) : string{
		$stream = new JavaBinaryStream();
		$stream->writeVarInt(1);
		$stream->writeString("minecraft:vanilla");
		return $stream->getBuffer();
	}

	public static function buildBrandCustomPayload(int $protocol) : string{
		$stream = new JavaBinaryStream();
		$stream->writeString("minecraft:brand");
		$stream->writeString("Axiom");
		return $stream->getBuffer();
	}

	public static function buildTagsPayload(int $protocol) : string{
		if(self::normalizeProtocol($protocol) === JavaProtocol::PROTOCOL_1_21_4){
			return Registry1214::buildTagsPayload();
		}
		$tagsByRegistry = self::getTags($protocol);
		$stream = new JavaBinaryStream();
		$stream->writeVarInt(count($tagsByRegistry));
		foreach($tagsByRegistry as $registryId => $tags){
			$stream->writeString($registryId);
			$stream->writeVarInt(count($tags));
			foreach($tags as $tagName => $ids){
				$stream->writeString($tagName);
				$stream->writeVarInt(count($ids));
				foreach($ids as $id){
					$stream->writeVarInt((int) $id);
				}
			}
		}
		return $stream->getBuffer();
	}

	public static function buildEmptyTagsPayload(int $protocol) : string{
		if(self::normalizeProtocol($protocol) === JavaProtocol::PROTOCOL_1_21_4){
			return Registry1214::buildEmptyTagsPayload();
		}
		$tagsByRegistry = self::getTags($protocol);
		$stream = new JavaBinaryStream();
		$stream->writeVarInt(count($tagsByRegistry));
		foreach($tagsByRegistry as $registryId => $_tags){
			$stream->writeString($registryId);
			$stream->writeVarInt(0);
		}
		return $stream->getBuffer();
	}

	/**
	 * @return string[]
	 */
	public static function buildRegistryPayloads(int $protocol, bool $clientKnowsCorePack) : array{
		$proto = self::normalizeProtocol($protocol);
		if($proto === JavaProtocol::PROTOCOL_1_21_4){
			return Registry1214::buildRegistryPayloads($clientKnowsCorePack);
		}

		$regData = self::getRegistryData($proto);
		$registries = $regData["registries"] ?? [];
		$dimDefs = $regData["dimensionDefinitions"] ?? [];
		$payloads = [];

		foreach($registries as $registryId => $entries){
			$stream = new JavaBinaryStream();
			$stream->writeString($registryId);
			$stream->writeVarInt(count($entries));
			foreach($entries as $entryKey){
				$stream->writeString($entryKey);
				if($registryId === "minecraft:dimension_type"){
					// Send overridden overworld height bounds [0, 256) and include other dims when core pack isn't cached.
					$mustSendDim = $entryKey === "minecraft:overworld" || $entryKey === "minecraft:overworld_caves" || !$clientKnowsCorePack;
					if($mustSendDim && isset($dimDefs[$entryKey]) && is_array($dimDefs[$entryKey])){
						$stream->writeBool(true);
						$stream->writeAnonymousNbt(self::jsonToCompoundTag("", $dimDefs[$entryKey]));
					}else{
						$stream->writeBool(false);
					}
					continue;
				}

				if($clientKnowsCorePack){
					$stream->writeBool(false);
				}else{
					$nbt = self::buildFallbackTag($registryId, (string) $entryKey);
					if($nbt !== null){
						$stream->writeBool(true);
						$stream->writeAnonymousNbt($nbt);
					}else{
						$stream->writeBool(false);
					}
				}
			}
			$payloads[] = $stream->getBuffer();
		}

		return $payloads;
	}

	/**
	 * @param array<string, mixed> $data
	 */
	private static function jsonToCompoundTag(string $name, array $data) : CompoundTag{
		$children = [];
		foreach($data as $key => $value){
			$k = (string) $key;
			if(is_bool($value)){
				$children[] = new ByteTag($k, $value ? 1 : 0);
			}elseif(is_int($value)){
				$children[] = new IntTag($k, $value);
			}elseif(is_float($value)){
				$children[] = new FloatTag($k, $value);
			}elseif(is_string($value)){
				$children[] = new StringTag($k, $value);
			}elseif(is_array($value)){
				$isList = $value === [] || array_keys($value) === range(0, count($value) - 1);
				if($isList){
					$items = [];
					foreach($value as $elem){
						if(is_array($elem)){
							$items[] = self::jsonToCompoundTag("", $elem);
						}elseif(is_string($elem)){
							$items[] = new StringTag("", $elem);
						}elseif(is_int($elem)){
							$items[] = new IntTag("", $elem);
						}
					}
					$children[] = new ListTag($k, $items);
				}else{
					$children[] = self::jsonToCompoundTag($k, $value);
				}
			}
		}
		return new CompoundTag($name, $children);
	}

	private static function buildFallbackTag(string $registryId, string $entryKey) : ?CompoundTag{
		return match($registryId){
			"minecraft:worldgen/biome" => new CompoundTag("", [
				new ByteTag("has_precipitation", 1),
				new FloatTag("temperature", 0.8),
				new FloatTag("downfall", 0.4),
				new CompoundTag("effects", [
					new IntTag("water_color", 4159204),
				]),
			]),
			"minecraft:damage_type" => new CompoundTag("", [
				new StringTag("message_id", "generic"),
				new FloatTag("exhaustion", 0.0),
				new StringTag("scaling", "when_caused_by_living_non_player"),
			]),
			"minecraft:chat_type" => new CompoundTag("", [
				new CompoundTag("chat", [
					new StringTag("translation_key", "chat.type.text"),
					new CompoundTag("style", []),
				]),
				new CompoundTag("narration", [
					new StringTag("translation_key", "chat.type.text.narrate"),
					new CompoundTag("style", []),
				]),
			]),
			default => null,
		};
	}
}
