<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\multiversion\biomes;

use pocketmine\utils\Color;
use pocketmine\network\mcpe\protocol\BiomeDefinitionListPacket;
use pocketmine\network\mcpe\protocol\types\biome\BiomeDefinitionEntry;
use pocketmine\network\mcpe\protocol\ProtocolInfo;
use RuntimeException;
use function array_diff;
use function scandir;
use function file_get_contents;
use function json_decode;
use function krsort;
use function count;
use const pocketmine\RESOURCE_PATH;

class BiomeDefinitionPalette{
    protected static $biomeDefs = null;

    public static function init() : void{
        self::$biomeDefs = [];
        $biomeDefsDirectory = RESOURCE_PATH . '/vanilla/biomes/';
        foreach(array_diff(scandir($biomeDefsDirectory), ["..", "."]) as $protocol){
            $protocol = (int) $protocol;
            if($protocol >= ProtocolInfo::PROTOCOL_800){
                $data = json_decode(file_get_contents($biomeDefsDirectory . $protocol . '/biome_definitions.json'), true);

				$entries = [];
                foreach($data as $biomeName => $biomeDefinition){
                    $mapWaterColour = $biomeDefinition["mapWaterColour"];
			    	$entries[] = new BiomeDefinitionEntry(
				    	(string) $biomeName,
				    	$biomeDefinition["id"],
				    	$biomeDefinition["temperature"],
				    	$biomeDefinition["downfall"],
				    	$biomeDefinition["redSporeDensity"] ?? 0.0,
				    	$biomeDefinition["blueSporeDensity"] ?? 0.0,
				    	$biomeDefinition["ashDensity"] ?? 0.0,
				    	$biomeDefinition["whiteAshDensity"] ?? 0.0,
				    	$biomeDefinition["depth"],
					    $biomeDefinition["scale"],
					    new Color(
					    	$mapWaterColour["r"],
					    	$mapWaterColour["g"],
					    	$mapWaterColour["b"],
					    	$mapWaterColour["a"]
				    	),
				    	$biomeDefinition["rain"],
				    	count($biomeDefinition["tags"]) > 0 ? $biomeDefinition["tags"] : null,
				    	null,
				    	$biomeDefinition["foliageSnow"] ?? 0.0
			    	);
                }
                $packet = BiomeDefinitionListPacket::fromDefinitions($entries);
            }else{
                $packet = BiomeDefinitionListPacket::create(file_get_contents($biomeDefsDirectory . $protocol . '/biome_definitions.nbt'));
            }
            self::$biomeDefs[$protocol] = $packet;
        }
        krsort(self::$biomeDefs);
    }

    public static function getBiomeDefinitionListPacket(int $playerProtocol) : BiomeDefinitionListPacket{
        foreach(self::$biomeDefs as $protocol => $biomeDefinitionList){
            if($playerProtocol >= $protocol){
                return $biomeDefinitionList;
            }
        }
        throw new RuntimeException("Not founded biome definition list packet for protocol $playerProtocol, MCBE library need to update");
    }
}

/* Based on PocketMine-MP (LGPL-3.0) */
