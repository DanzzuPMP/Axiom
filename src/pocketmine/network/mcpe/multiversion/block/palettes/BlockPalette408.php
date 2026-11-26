<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\multiversion\block\palettes;

use pocketmine\block\BlockIds;
use pocketmine\nbt\NetworkLittleEndianNBTStream;
use pocketmine\nbt\LittleEndianNBTStream;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\ListTag;
use pocketmine\utils\AssumptionFailedError;
use function file_get_contents;
use const pocketmine\RESOURCE_PATH;

final class BlockPalette408 extends Palette{

	private static $legacyToRuntimeMap = [];
	private static $runtimeToLegacyMap = [];
	private static $bedrockKnownStates = null;
    private static $encodedPalette = null;

	public function __construct(){
		
	}

	public static function init() : void{
		$runtimeBlockStatesFile = file_get_contents(RESOURCE_PATH . "/vanilla/palette/408/runtime_block_states.dat");
		if($runtimeBlockStatesFile === false){
			throw new AssumptionFailedError("Missing required resource file");
		}

		$stream = (new LittleEndianNBTStream())->read($runtimeBlockStatesFile)->getValue();
		self::$bedrockKnownStates = $stream;
		self::$encodedPalette = (new NetworkLittleEndianNBTStream())->write(new ListTag("", self::$bedrockKnownStates));

		foreach($stream as $runtimeId => $tag){
			if(!$tag->hasTag("LegacyStates")){
				continue;
			}

			$legacyStates = $tag->getListTag("LegacyStates")->getValue()[0];
			$id = $legacyStates->getInt("id");
			$meta = $legacyStates->getShort("val");

			self::registerMapping($runtimeId, $id, $meta);
		}
	}

	private static function lazyInit() : void{
		if(self::$bedrockKnownStates === null){
			self::init();
		}
	}

	public static function toStaticRuntimeId(int $id, int $meta = 0) : int{
		self::lazyInit();
		
		return self::$legacyToRuntimeMap[($id << 4) | $meta] ?? self::$legacyToRuntimeMap[$id << 4] ?? self::$legacyToRuntimeMap[BlockIds::INFO_UPDATE << 4];
	}

	public static function fromStaticRuntimeId(int $runtimeId) : array{
		self::lazyInit();
		if(isset(self::$runtimeToLegacyMap[$runtimeId])){
	    	$v = self::$runtimeToLegacyMap[$runtimeId];
	    	return [$v >> 4, $v & 0xf];
		}else{
		    return [0, 0];
		}
	}

	private static function registerMapping(int $staticRuntimeId, int $legacyId, int $legacyMeta) : void{
		self::$legacyToRuntimeMap[($legacyId << 4) | $legacyMeta] = $staticRuntimeId;
		self::$runtimeToLegacyMap[$staticRuntimeId] = ($legacyId << 4) | $legacyMeta;
	}

	public static function getBedrockKnownStates() : array{
		self::lazyInit();
		return self::$bedrockKnownStates;
	}

	public static function getEncodedPalette() : string{
	    self::lazyInit();
		return self::$encodedPalette;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
