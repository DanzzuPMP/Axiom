<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\level\format\io\region;

use pocketmine\block\Block;
use pocketmine\utils\BinaryStream;
use pocketmine\world\format\io\SubChunkConverter;
use pocketmine\level\format\SubChunk;
use pocketmine\nbt\tag\ByteArrayTag;
use pocketmine\nbt\tag\CompoundTag;

class PMAnvil extends Anvil{

	public const REGION_FILE_EXTENSION = "mcapm";

	protected function serializeSubChunk(SubChunk $subChunk) : CompoundTag{
		return new CompoundTag("", [
			new ByteArrayTag("Blocks",     self::serializeBlockLayers($subChunk))
		]);
	}

	protected function deserializeSubChunk(CompoundTag $subChunk) : SubChunk{
		if($subChunk->hasTag("Data")){
			$blockLayers = [SubChunkConverter::convertSubChunkXZY(
			    self::readFixedSizeByteArray($subChunk, "Blocks", 4096),
                            self::readFixedSizeByteArray($subChunk, "Data", 2048)
			)];
			$emptyBlockId = Block::AIR << Block::INTERNAL_METADATA_BITS;
		}else{
			$stream = new BinaryStream($subChunk->getByteArray("Blocks"));
			[$emptyBlockId, $blockLayers] = self::deserializeBlockLayers($stream);
		}

		return new SubChunk(
			$emptyBlockId,
			$blockLayers
		);
	}

	public static function getProviderName() : string{
		return "pmanvil";
	}

	public static function getPcWorldFormatVersion() : int{
		return -1; 
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
