<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\multiversion\block\palettes;

use pocketmine\block\BlockIds;
use pocketmine\nbt\BigEndianNBTStream;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\utils\AssumptionFailedError;
use function file_get_contents;
use const pocketmine\RESOURCE_PATH;

final class BlockPalette2225 extends Palette{

	private static $legacyToRuntimeMap = [];
	private static $runtimeToLegacyMap = [];
	private static $bedrockKnownStates = null;

	public function __construct(){
		
	}

	public static function init() : void{
		$runtimeBlockStatesFile = file_get_contents(RESOURCE_PATH . "/vanilla/palette/2225/runtime_block_states.dat");
		if($runtimeBlockStatesFile === false){
			throw new AssumptionFailedError("Missing required resource file for BlockPalette2225");
		}

		$stream = (new BigEndianNBTStream())->readCompressed($runtimeBlockStatesFile)->getValue();
		self::$bedrockKnownStates = $stream;

		foreach($stream as $tag){
			$id = $tag->getInt("id");
			$meta = $tag->getShort("data");
			if($meta > 15){
				continue;
			}
			$runtimeId = $tag->getInt("runtimeId");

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
		return self::$legacyToRuntimeMap[($id << 4) | $meta] ?? self::$legacyToRuntimeMap[$id << 4] ?? self::$legacyToRuntimeMap[BlockIds::INFO_UPDATE << 4] ?? self::$legacyToRuntimeMap[0] ?? 18894;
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
		if(!isset(self::$legacyToRuntimeMap[($legacyId << 4) | $legacyMeta])){
			self::$legacyToRuntimeMap[($legacyId << 4) | $legacyMeta] = $staticRuntimeId;
		}
		self::$runtimeToLegacyMap[$staticRuntimeId] = ($legacyId << 4) | $legacyMeta;
	}

	public static function getBedrockKnownStates() : array{
		self::lazyInit();
		return self::$bedrockKnownStates;
	}
}
