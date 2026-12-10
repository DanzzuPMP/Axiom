<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\chunk;

use pocketmine\block\Block;
use pocketmine\block\BlockFactory;
use pocketmine\network\mcpe\protocol\ProtocolInfo;
use pocketmine\world\format\PalettedBlockArray;
use function str_repeat;
use function ord;
use function chr;

final class ChunkConverter{

	/**
	 * @return array{0: int, 1: int}
	 */
	private static function downgradeLegacyBlock(int $legacyId, int $legacyMeta, int $protocol) : array{
		if($protocol < ProtocolInfo::PROTOCOL_90){
			// Pre-1.0 clients (0.14 - 0.15.10) do not support blocks added in 1.0+ or IDs > 255.
			// Map to the closest visual equivalent so worlds never crash or show green update! blocks.
			return match($legacyId){
				119 => [0, 0],   // END_PORTAL -> AIR + portal particles
				122 => [173, 0], // DRAGON_EGG -> COAL_BLOCK
				130 => [54, $legacyMeta & 0x07], // ENDER_CHEST -> CHEST (1.0+ block crashes 0.15)
				160 => [102, 0], // STAINED_GLASS_PANE -> GLASS_PANE
				166 => [20, 0],  // BARRIER -> GLASS
				176, 177 => [0, 0], // BANNER -> AIR (1.2+ block/tile crashes 0.15)
				137, 188, 189 => [159, 0], // COMMAND_BLOCK variants -> TERRACOTTA
				200 => [35, 2],  // CHORUS_FLOWER -> MAGENTA WOOL
				201 => [159, 10], // PURPUR_BLOCK -> PURPLE TERRACOTTA
				202 => [155, 2], // PURPUR_PILLAR -> QUARTZ PILLAR
				203 => [109, $legacyMeta & 0x07], // PURPUR_STAIRS -> STONE_BRICK_STAIRS
				204 => [43, 7],  // DOUBLE_PURPUR_SLAB -> DOUBLE QUARTZ SLAB
				205, 218 => [54, $legacyMeta & 0x07], // SHULKER_BOX -> CHEST
				206 => [24, 2],  // END_BRICKS -> SMOOTH SANDSTONE
				207 => [59, $legacyMeta & 0x07], // BEETROOT_BLOCK -> WHEAT
				208 => [50, 5],  // END_ROD -> TORCH
				209 => [0, 0],   // END_GATEWAY -> AIR + 1x1x1 star/beam particles
				213 => [87, 0],  // MAGMA -> NETHERRACK
				214, 215 => [112, 0], // NETHER_WART_BLOCK / RED_NETHER_BRICK -> NETHER_BRICK_BLOCK
				216 => [155, 2], // BONE_BLOCK -> QUARTZ PILLAR
				219, 220, 221, 222, 223, 224, 225, 226, 227, 228, 229, 231, 232, 233, 234, 235 => [159, max(0, $legacyId - 219) & 0x0f], // Glazed Terracotta -> Terracotta
				240 => [159, 10], // CHORUS_PLANT -> PURPLE TERRACOTTA
				410 => [86, $legacyMeta & 0x03], // CARVED_PUMPKIN -> PUMPKIN
				525, 544 => [49, 0], // NETHERITE / CRYING_OBSIDIAN -> OBSIDIAN
				541 => [101, 0], // CHAIN_BLOCK -> IRON_BARS
				210, 211, 212, 217, 230, 238, 239, 242, 250, 251, 252, 253, 254 => [1, 0],
				default => $legacyId > 255 ? [1, 0] : [$legacyId, $legacyMeta]
			};
		}
		if($legacyId > 255){
			return [248, 0];
		}
		if($protocol <= ProtocolInfo::PROTOCOL_70 && ($legacyId === 29 || $legacyId === 33 || $legacyId === 34 || $legacyId === 250 || $legacyId === 251)){
			return [248, 0];
		}
		return [$legacyId, $legacyMeta];
	}

    public static function convertSubChunkFromPaletteXZY(PalettedBlockArray $palettedBlockArray, int $protocol) : array{
		
		$blockIdArray = "";
		$blockDataArray = "";
		for($x = 0; $x < 16; ++$x){
			for($z = 0; $z < 16; ++$z){
			    for($y = 0; $y < 16; ++$y){
				    $fullBlock = $palettedBlockArray->get($x, $y, $z);
					$block = BlockFactory::get($fullBlock >> Block::INTERNAL_METADATA_BITS, $fullBlock & Block::INTERNAL_METADATA_MASK);
					$block = $block->getBlockProtocol($protocol) ?? $block;
					[$legacyId, $legacyMeta] = self::downgradeLegacyBlock($block->getId(), $block->getDamage(), $protocol);

					$blockIdArray[($x << 8) | ($z << 4) | $y] = chr($legacyId);
					$indexData = ($x << 7) | ($z << 3) | ($y >> 1);
					if(($y & 1) === 0){
							  $blockDataArray[$indexData] = chr((ord($blockDataArray[$indexData] ?? chr(0)) & 0xf0) | ($legacyMeta & 0x0f));
					}else{
	    	            $blockDataArray[$indexData] = chr((($legacyMeta & 0x0f) << 4) | (ord($blockDataArray[$indexData] ?? chr(0)) & 0x0f));
					}
				}
			}
		}

		return [$blockIdArray, $blockDataArray];
    }

    public static function convertSubChunkFromPaletteColumn(array $palettedBlocks, int $protocol) : array{
        $ids = str_repeat("\x00", 32768);
        $data = str_repeat("\x00", 16384);

        $yOffset = 0;
        foreach($palettedBlocks as $palettedBlockArray){
            for($x = 0; $x < 16; ++$x){
                for($z = 0; $z < 16; ++$z){
                    for($y = 0; $y < 16; ++$y){
                        $yy = ($yOffset << 4) | $y;
                        $idx = ($x << 11) | ($z << 7) | $yy;
                        $dataIdx = $idx >> 1;
                
				        $fullBlock = $palettedBlockArray->get($x, $y, $z);
				    	$block = BlockFactory::get($fullBlock >> Block::INTERNAL_METADATA_BITS, $fullBlock & Block::INTERNAL_METADATA_MASK);
				    	$block = $block->getBlockProtocol($protocol) ?? $block;
				    	[$legacyId, $legacyMeta] = self::downgradeLegacyBlock($block->getId(), $block->getDamage(), $protocol);

                        $ids[$idx] = chr($legacyId);

                        $current = ord($data[$dataIdx] ?? "\x00");
                        if(($yy & 1) === 0){
                            $current = ($current & 0xf0) | $legacyMeta;
                        }else{
                            $current = ($current & 0x0f) | ($legacyMeta << 4);
                        }
                        $data[$dataIdx] = chr($current);
                    }
                }
            }

            $yOffset++;
        }

        return [$ids, $data];
    }

    public static function unreorderNibbleArray(string $reordered, string $commonValue = "\x00") : string {
        $result = str_repeat($commonValue, 2048);

        if($reordered !== $result){
            $i = 0;
            for($x = 0; $x < 8; ++$x){
                for($z = 0; $z < 16; ++$z){
                    $zx = (($z << 3) | $x);
                    for($y = 0; $y < 8; ++$y){
                        $j = (($y << 8) | $zx);
                        $j80 = ($j | 0x80);
                    
                        if($reordered[$i] === $commonValue && $reordered[$i | 0x80] === $commonValue){
                            
                        }else{
                            $byte1 = ord($reordered[$i]);
                            $byte2 = ord($reordered[$i | 0x80]);

                            $result[$j]   = chr($byte1 & 0x0f | (($byte2 & 0x0f) << 4));
                            $result[$j80] = chr(($byte1 >> 4) | ($byte2 & 0xf0));
                        }
                        $i++;
                    }
                }
                $i += 128;
            }
        }

        return $result;
    }
}

/* Based on PocketMine-MP (LGPL-3.0) */
