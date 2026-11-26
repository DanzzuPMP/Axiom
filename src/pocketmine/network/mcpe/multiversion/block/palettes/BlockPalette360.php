<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\multiversion\block\palettes;

use pocketmine\block\BlockIds;
use pocketmine\network\mcpe\NetworkBinaryStream;
use function count;
use function file_get_contents;
use function getmypid;
use function json_decode;
use function mt_rand;
use function mt_srand;
use function shuffle;
use const pocketmine\RESOURCE_PATH;

final class BlockPalette360 extends Palette{

	private static $legacyToRuntimeMap = [];
	private static $runtimeToLegacyMap = [];
	private static $bedrockKnownStates = null;
    private static $encodedPalette = null;

	public function __construct(){
		
	}

	public static function init() : void{
		$legacyIdMap = json_decode(file_get_contents(RESOURCE_PATH . "/vanilla/palette/block_id_map360.json"), true);

		$compressedTable = json_decode(file_get_contents(RESOURCE_PATH . "/vanilla/palette/360/BlockPalette.json"), true);
		$decompressed = [];

		foreach($compressedTable as $prefix => $entries){
			foreach($entries as $shortStringId => $states){
				foreach($states as $state){
				    $name = "$prefix:$shortStringId";
					$decompressed[] = [
						"name" => $name,
						"data" => $state,
						"legacy_id" => $legacyIdMap[$name]
					];
				}
			}
		}
		self::$bedrockKnownStates = self::randomizeTable($decompressed);

		foreach(self::$bedrockKnownStates as $k => $obj){
			if($obj["data"] > 15){
				
				continue;
			}
			
			self::registerMapping($k, $obj["legacy_id"], $obj["data"]);
		}

		$stream = new NetworkBinaryStream();
		$stream->putUnsignedVarInt(count(self::$bedrockKnownStates));
		foreach(self::$bedrockKnownStates as $v){
			$stream->putString($v["name"]);
			$stream->putLShort($v["data"]);
			$stream->putLShort($v["legacy_id"]);
		}
		self::$encodedPalette = $stream->getBuffer();
	}

	private static function lazyInit() : void{
		if(self::$bedrockKnownStates === null){
			self::init();
		}
	}

	private static function randomizeTable(array $table) : array{
		$postSeed = mt_rand(); 
		mt_srand(getmypid() ?: 0); 
		shuffle($table);
		mt_srand($postSeed); 
		return $table;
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
