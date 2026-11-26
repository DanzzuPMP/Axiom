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
use function json_decode;
use const pocketmine\RESOURCE_PATH;

final class BlockPalette330 extends Palette{

	private static $staticRuntimeIdMap = [];
	private static $legacyIdMap = [];
    private static $encodedPalette = null;

	public function __construct(){
		
	}

	public static function init() : void{
		$runtimeIdMap = json_decode(file_get_contents(RESOURCE_PATH . "/vanilla/palette/330/BlockPalette.json"), true);
		$legacyIdMap = json_decode(file_get_contents(RESOURCE_PATH . "/vanilla/palette/block_id_map330.json"), true);
		foreach($runtimeIdMap as $k => $obj){
			
			if(!isset($legacyIdMap[$obj["name"]])){
				continue;
			}
			self::registerMapping($k, $legacyIdMap[$obj["name"]], $obj["data"]);
		}

		$stream = new NetworkBinaryStream();
		$stream->putUnsignedVarInt(count($runtimeIdMap));
		foreach($runtimeIdMap as $v){
			$stream->putString($v["name"]);
			$stream->putLShort($v["data"]);
		}
		self::$encodedPalette = $stream->getBuffer();
	}

	private static function lazyInit() : void{
		if(self::$encodedPalette === null){
			self::init();
		}
	}

	public static function toStaticRuntimeId(int $id, int $meta = 0) : int{
	    self::lazyInit();
		
		return self::$staticRuntimeIdMap[($id << 4) | $meta] ?? self::$staticRuntimeIdMap[$id << 4] ?? self::$staticRuntimeIdMap[BlockIds::INFO_UPDATE << 4];
	}

	public static function fromStaticRuntimeId(int $runtimeId) : array{
	    self::lazyInit();
	    if(isset(self::$legacyIdMap[$runtimeId])){
	    	$v = self::$legacyIdMap[$runtimeId];
	    	return [$v >> 4, $v & 0xf];
    	}else{
    	    return [0, 0];
    	}
	}

	private static function registerMapping(int $staticRuntimeId, int $legacyId, int $legacyMeta) : void{
		self::$staticRuntimeIdMap[($legacyId << 4) | $legacyMeta] = $staticRuntimeId;
		self::$legacyIdMap[$staticRuntimeId] = ($legacyId << 4) | $legacyMeta;
	}

	public static function getEncodedPalette() : string{
	    self::lazyInit();
		return self::$encodedPalette;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
