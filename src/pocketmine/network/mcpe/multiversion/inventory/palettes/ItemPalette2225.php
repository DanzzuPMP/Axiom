<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\multiversion\inventory\palettes;

use InvalidArgumentException;
use InvalidStateException;
use pocketmine\network\mcpe\NetworkBinaryStream;
use pocketmine\network\mcpe\protocol\types\ItemTypeEntry;
use pocketmine\nbt\LittleEndianNBTStream;
use pocketmine\nbt\tag\CompoundTag;
use UnexpectedValueException;
use function array_key_exists;
use function count;
use function file_get_contents;
use function json_decode;
use function base64_decode;
use const pocketmine\RESOURCE_PATH;

final class ItemPalette2225 extends Palette{
	private static $stringToRuntimeIdMap = [];
	private static $runtimeToStringIdMap = [];

	private static $simpleLegacyToRuntimeIdMap = [];
	private static $simpleRuntimeToLegacyIdMap = [];

	private static $complexLegacyToRuntimeIdMap = []; 
	private static $complexRuntimeToLegacyIdMap = []; 

	private static $entries;

	public static function init() : void{
		$itemMap = json_decode(file_get_contents(RESOURCE_PATH . "/vanilla/items/2225/r16_to_current_item_map.json"), true);

		$stringToIntMap = json_decode(file_get_contents(RESOURCE_PATH . "/vanilla/item_id_map712.json"), true);

		$simpleMappings = [];
		foreach($itemMap["simple"] as $oldId => $newId){
			if(!isset($stringToIntMap[$oldId])){
				
				continue;
			}
			$simpleMappings[$newId] = $stringToIntMap[$oldId];
		}
		foreach($stringToIntMap as $stringId => $intId){
            if(isset($simpleMappings[$stringId])){
                throw new InvalidStateException("Old ID $stringId collides with new ID");
            }
            $simpleMappings[$stringId] = $intId;
        }

		$complexMappings = [];
		foreach($itemMap["complex"] as $oldId => $map){
			foreach($map as $meta => $newId){
				if(!isset($stringToIntMap[$oldId])){
					
					continue;
				}
				$intId = $stringToIntMap[$oldId];
				if(isset($complexMappings[$newId]) && $complexMappings[$newId][0] === $intId && $complexMappings[$newId][1] <= $meta){
					
					
					
					continue;
				}
				$complexMappings[$newId] = [$intId, (int) $meta];
			}
		}

		$itemList = json_decode(file_get_contents(RESOURCE_PATH . "/vanilla/items/2225/required_item_list.json"), true);
		foreach($itemList as $stringId => $entry){
			$runtimeId = $entry["runtime_id"];

			self::$stringToRuntimeIdMap[$stringId] = $runtimeId;
			self::$runtimeToStringIdMap[$runtimeId] = $stringId;

			if(isset($complexMappings[$stringId])){
				[$id, $meta] = $complexMappings[$stringId];
				self::$complexLegacyToRuntimeIdMap[$id][$meta] = $runtimeId;
				self::$complexRuntimeToLegacyIdMap[$runtimeId] = [$id, $meta];
			}elseif(isset($simpleMappings[$stringId])){
				self::$simpleLegacyToRuntimeIdMap[$simpleMappings[$stringId]] = $runtimeId;
				self::$simpleRuntimeToLegacyIdMap[$runtimeId] = $simpleMappings[$stringId];
			}else{
				
				continue;
			}
		}

		$entries = [];
		$emptyNBT = new CompoundTag();
		$nbtSerializer = new LittleEndianNBTStream();
		foreach($itemList as $stringId => $entry){
			$entries[] = new ItemTypeEntry(
				$stringId,
				$entry["runtime_id"],
				$entry["component_based"],
				$entry["version"],
				isset($entry["component_nbt"]) ? $nbtSerializer->read(base64_decode($entry["component_nbt"])) : $emptyNBT
			);
		}
		self::$entries = $entries;
	}

	public static function lazyInit() : void{
		if(self::$entries === null){
			self::init();
		}
	}

	public static function getStringFromRuntimeId(int $runtimeId) : string{
		return self::$runtimeToStringIdMap[$runtimeId] ?? "minecraft:unknown";
	}

	public static function getRuntimeFromStringId(string $stringId) : int{
		return self::$stringToRuntimeIdMap[$stringId] ?? -1;
	}

	public static function getRuntimeFromLegacyIdQuiet(int $id, int $meta = 0) : ?array{
		if($meta === -1){
			$meta = 0x7fff;
		}
		if(isset(self::$complexLegacyToRuntimeIdMap[$id][$meta])){
			return [self::$complexLegacyToRuntimeIdMap[$id][$meta], 0];
		}
		if(array_key_exists($id, self::$simpleLegacyToRuntimeIdMap)){
			return [self::$simpleLegacyToRuntimeIdMap[$id], $meta];
		}

		return null;
	}

	public static function getRuntimeFromLegacyId(int $id, int $meta = 0) : array{
	    return self::getRuntimeFromLegacyIdQuiet($id, $meta) ??
		    throw new InvalidArgumentException("Unmapped ID/metadata combination $id:$meta");
	}

	public static function getLegacyFromRuntimeId(int $runtimeId, int $runtimeMeta, &$isComplex = false) : array{
		if(isset(self::$complexRuntimeToLegacyIdMap[$runtimeId])){
			if($runtimeMeta !== 0){
				throw new UnexpectedValueException("Unexpected non-zero network meta on complex item mapping");
			}

			$isComplex = true;
			return self::$complexRuntimeToLegacyIdMap[$runtimeId];
		}
		if(isset(self::$simpleRuntimeToLegacyIdMap[$runtimeId])){
			return [self::$simpleRuntimeToLegacyIdMap[$runtimeId], $runtimeMeta];
		}
		throw new InvalidArgumentException("Unmapped network ID/metadata combination $runtimeId:$runtimeMeta");
	}

	public static function getLegacyFromRuntimeIdWildcard(int $runtimeId, int $runtimeMeta) : array{
		if($runtimeMeta !== 0x7fff){
			return self::getLegacyFromRuntimeId($runtimeId, $runtimeMeta);
		}

		$isComplex = false;
		[$id, $meta] = self::getLegacyFromRuntimeId($runtimeId, 0, $isComplex);

		if($isComplex){
			return [$id, $meta];
		}else{
			return [$id, -1];
		}
	}

	public static function getEntries() : array{
		return self::$entries;
	}
}
