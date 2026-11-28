<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace Axiom\Java\Registry;

use Axiom\Java\Network\JavaBinaryStream;
use Axiom\Java\Protocol\Protocol1214;
use pocketmine\nbt\tag\ByteTag;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\DoubleTag;
use pocketmine\nbt\tag\FloatTag;
use pocketmine\nbt\tag\IntTag;
use pocketmine\nbt\tag\StringTag;
use RuntimeException;
use function count;
use function dirname;
use function file_get_contents;
use function is_array;
use function json_decode;

final class Registry1214{

	/** @var array<string, string[]>|null */
	private static ?array $registries = null;

	/**
	 * @return array<string, string[]>
	 */
	public static function getRegistries() : array{
		if(self::$registries === null){
			$path = dirname(__DIR__) . "/data/registries_1214.json";
			$raw = @file_get_contents($path);
			$decoded = is_string($raw) ? json_decode($raw, true) : null;
			if(!is_array($decoded)){
				throw new RuntimeException("Failed to load Java 1.21.4 registry data");
			}
			self::$registries = $decoded;
		}
		return self::$registries;
	}

	public static function buildKnownPacksPayload() : string{
		$stream = new JavaBinaryStream();
		$stream->writeVarInt(1);
		$stream->writeString("minecraft");
		$stream->writeString("core");
		$stream->writeString(Protocol1214::MINECRAFT_VERSION);
		return $stream->getBuffer();
	}

	public static function buildFeatureFlagsPayload() : string{
		$stream = new JavaBinaryStream();
		$stream->writeVarInt(1);
		$stream->writeString("minecraft:vanilla");
		return $stream->getBuffer();
	}

	public static function buildBrandCustomPayload() : string{
		$stream = new JavaBinaryStream();
		$stream->writeString("minecraft:brand");
		$stream->writeString(class_exists(\Axiom\Brand::class) ? \Axiom\Brand::NAME : hex2bin("4178696f6d"));
		return $stream->getBuffer();
	}

	public static function getTags() : array{
		static $cached = null;
		if($cached !== null){
			return $cached;
		}
		$path = __DIR__ . "/../data/tags_1214.json";
		if(!is_file($path)){
			return $cached = [];
		}
		$raw = file_get_contents($path);
		$decoded = is_string($raw) ? json_decode($raw, true) : null;
		return $cached = is_array($decoded) ? $decoded : [];
	}

	public static function buildTagsPayload() : string{
		$tagsByRegistry = self::getTags();
		if($tagsByRegistry === []){
			return self::buildEmptyTagsPayload();
		}
		$stream = new JavaBinaryStream();
		$stream->writeVarInt(count($tagsByRegistry));
		foreach($tagsByRegistry as $registryId => $tags){
			$stream->writeString((string) $registryId);
			$stream->writeVarInt(count($tags));
			foreach($tags as $tagName => $entries){
				$stream->writeString((string) $tagName);
				$stream->writeVarInt(count($entries));
				foreach($entries as $entryId){
					$stream->writeVarInt((int) $entryId);
				}
			}
		}
		return $stream->getBuffer();
	}

	public static function buildEmptyTagsPayload() : string{
		$stream = new JavaBinaryStream();
		$stream->writeVarInt(0);
		return $stream->getBuffer();
	}

	/**
	 * Builds all configuration Registry Data packet payloads in registry order.
	 *
	 * @return string[]
	 */
	public static function buildRegistryPayloads(bool $clientKnowsCorePack) : array{
		$payloads = [];
		foreach(self::getRegistries() as $registryId => $entries){
			$stream = new JavaBinaryStream();
			$stream->writeString($registryId);
			$stream->writeVarInt(count($entries));
			foreach($entries as $entryKey){
				$stream->writeString($entryKey);
				if($registryId === "minecraft:dimension_type" && ($entryKey === "minecraft:overworld" || $entryKey === "minecraft:overworld_caves" || !$clientKnowsCorePack)){
					// Send explicit 0..255 height bounds matching Axiom internal chunk height.
					$stream->writeBool(true);
					$stream->writeAnonymousNbt(self::buildDimensionTypeNbt($entryKey));
				}else{
					$stream->writeBool(false);
				}
			}
			$payloads[] = $stream->getBuffer();
		}
		return $payloads;
	}

	public static function buildDimensionTypeNbt(string $dimensionKey) : CompoundTag{
		if($dimensionKey === "minecraft:the_nether"){
			return new CompoundTag("", [
				new FloatTag("ambient_light", 0.1),
				new ByteTag("bed_works", 0),
				new DoubleTag("coordinate_scale", 8.0),
				new StringTag("effects", "minecraft:the_nether"),
				new IntTag("fixed_time", 18000),
				new ByteTag("has_ceiling", 1),
				new ByteTag("has_raids", 0),
				new ByteTag("has_skylight", 0),
				new IntTag("height", 256),
				new StringTag("infiniburn", "#minecraft:infiniburn_nether"),
				new IntTag("logical_height", 128),
				new IntTag("min_y", 0),
				new IntTag("monster_spawn_block_light_limit", 15),
				new IntTag("monster_spawn_light_level", 7),
				new ByteTag("natural", 0),
				new ByteTag("piglin_safe", 1),
				new ByteTag("respawn_anchor_works", 1),
				new ByteTag("ultrawarm", 1)
			]);
		}
		if($dimensionKey === "minecraft:the_end"){
			return new CompoundTag("", [
				new FloatTag("ambient_light", 0.0),
				new ByteTag("bed_works", 0),
				new DoubleTag("coordinate_scale", 1.0),
				new StringTag("effects", "minecraft:the_end"),
				new IntTag("fixed_time", 6000),
				new ByteTag("has_ceiling", 0),
				new ByteTag("has_raids", 1),
				new ByteTag("has_skylight", 0),
				new IntTag("height", 256),
				new StringTag("infiniburn", "#minecraft:infiniburn_end"),
				new IntTag("logical_height", 256),
				new IntTag("min_y", 0),
				new IntTag("monster_spawn_block_light_limit", 0),
				new CompoundTag("monster_spawn_light_level", [
					new IntTag("max_inclusive", 7),
					new IntTag("min_inclusive", 0),
					new StringTag("type", "minecraft:uniform")
				]),
				new ByteTag("natural", 0),
				new ByteTag("piglin_safe", 0),
				new ByteTag("respawn_anchor_works", 0),
				new ByteTag("ultrawarm", 0)
			]);
		}

		$isCaves = $dimensionKey === "minecraft:overworld_caves";
		return new CompoundTag("", [
			new FloatTag("ambient_light", 0.0),
			new ByteTag("bed_works", 1),
			new DoubleTag("coordinate_scale", 1.0),
			new StringTag("effects", "minecraft:overworld"),
			new ByteTag("has_ceiling", $isCaves ? 1 : 0),
			new ByteTag("has_raids", 1),
			new ByteTag("has_skylight", 1),
			new IntTag("height", 256),
			new StringTag("infiniburn", "#minecraft:infiniburn_overworld"),
			new IntTag("logical_height", 256),
			new IntTag("min_y", 0),
			new IntTag("monster_spawn_block_light_limit", 0),
			new CompoundTag("monster_spawn_light_level", [
				new IntTag("max_inclusive", 7),
				new IntTag("min_inclusive", 0),
				new StringTag("type", "minecraft:uniform")
			]),
			new ByteTag("natural", 1),
			new ByteTag("piglin_safe", 0),
			new ByteTag("respawn_anchor_works", 0),
			new ByteTag("ultrawarm", 0)
		]);
	}
}
