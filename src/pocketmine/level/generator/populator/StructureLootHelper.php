<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\level\generator\populator;

use pocketmine\block\Block;
use pocketmine\item\Item;
use pocketmine\item\ItemFactory;
use pocketmine\level\format\Chunk;
use pocketmine\level\Level;
use pocketmine\math\Vector3;
use pocketmine\tile\Chest as TileChest;
use pocketmine\tile\MobSpawner as TileSpawner;
use pocketmine\tile\Tile;
use pocketmine\utils\Random;
use function count;
use function max;

/**
 * Hydrates Tile entities (loot chests and monster spawners) on the main thread after
 * async PopulationTask completes, using fast subchunk palette scanning so normal chunks
 * incur near-zero overhead. All generated loot is strictly 0.15.10-compatible.
 */
final class StructureLootHelper{

	private const CHEST_FULL_MASK = Block::CHEST << Block::INTERNAL_METADATA_BITS;
	private const SPAWNER_FULL_MASK = Block::MONSTER_SPAWNER << Block::INTERNAL_METADATA_BITS;

	public static function hydrateChunk(Level $level, Chunk $chunk) : void{
		$baseX = $chunk->getX() << 4;
		$baseZ = $chunk->getZ() << 4;
		$seed = $level->getSeed();

		foreach($chunk->getSubChunks() as $sy => $sub){
			if($sub->isEmpty(false)){
				continue;
			}
			$hasChest = false;
			$hasSpawner = false;
			foreach($sub->getBlockLayers() as $layer){
				foreach($layer->getPalette() as $fullId){
					$blockId = $fullId >> Block::INTERNAL_METADATA_BITS;
					if($blockId === Block::CHEST){
						$hasChest = true;
					}elseif($blockId === Block::MONSTER_SPAWNER){
						$hasSpawner = true;
					}
				}
			}
			if(!$hasChest and !$hasSpawner){
				continue;
			}

			$baseY = $sy << 4;
			for($lx = 0; $lx < 16; ++$lx){
				for($lz = 0; $lz < 16; ++$lz){
					for($ly = 0; $ly < 16; ++$ly){
						$id = $sub->getBlockId($lx, $ly, $lz);
						if($id !== Block::CHEST and $id !== Block::MONSTER_SPAWNER){
							continue;
						}
						$wx = $baseX + $lx;
						$wy = $baseY + $ly;
						$wz = $baseZ + $lz;
						$pos = new Vector3($wx, $wy, $wz);
						if($level->getTile($pos) !== null){
							continue;
						}

						if($id === Block::MONSTER_SPAWNER){
							$tile = Tile::createTile(Tile::MOB_SPAWNER, $level, TileSpawner::createNBT($pos));
							if($tile instanceof TileSpawner){
								$isNether = $level->getDimensionId() === 1 || $level->getBlockIdAt($wx, max(1, $wy - 1), $wz) === Block::NETHER_BRICK_BLOCK;
								$isEnd = $level->getDimensionId() === 2;
								$mobs = $isNether
									? [43, 43, 36, 34] // Blaze (43), Zombie Pigman (36), Skeleton (34)
									: ($isEnd ? [38, 38, 34] : [32, 34, 35, 32]);
								$r = new Random(($wx * 73856093) ^ ($wy * 19349663) ^ ($wz * 83492791) ^ $seed);
								$tile->setEntityId($mobs[$r->nextBoundedInt(count($mobs))]);
							}
						}else{
							$tile = Tile::createTile(Tile::CHEST, $level, TileChest::createNBT($pos));
							if($tile instanceof TileChest){
								$isNether = $level->getDimensionId() === 1 || $level->getBlockIdAt($wx, max(1, $wy - 1), $wz) === Block::NETHER_BRICK_BLOCK;
								$isEnd = $level->getDimensionId() === 2 || $level->getBlockIdAt($wx, max(1, $wy - 1), $wz) === Block::STAINED_CLAY;
								self::fillChestLoot($tile, $wx, $wy, $wz, $seed, $isNether, $isEnd);
							}
						}
					}
				}
			}
		}
	}

	private static function fillChestLoot(TileChest $tile, int $wx, int $wy, int $wz, int $seed, bool $isNether = false, bool $isEnd = false) : void{
		$r = new Random(($wx * 49979687) ^ ($wy * 67867967) ^ ($wz * 86028121) ^ $seed);
		$inv = $tile->getRealInventory();
		if($inv === null){
			return;
		}

		// Strictly 0.14 / 0.15.10-allowed loot pool
		if($isEnd && !$isNether){
			// End City / End Ship loot pool
			$pool = [
				[Item::DIAMOND, 0, 1, 4],
				[Item::EMERALD, 0, 1, 4],
				[Item::GOLD_INGOT, 0, 2, 7],
				[Item::IRON_INGOT, 0, 2, 8],
				[Item::ENDER_PEARL, 0, 1, 3],
				[Item::OBSIDIAN, 0, 2, 6],
				[Item::DIAMOND_SWORD, 0, 1, 1],
				[Item::DIAMOND_PICKAXE, 0, 1, 1],
				[Item::DIAMOND_CHESTPLATE, 0, 1, 1],
				[Item::GOLDEN_APPLE, 0, 1, 1],
				[Item::SADDLE, 0, 1, 1],
			];
			$rolls = 4 + $r->nextBoundedInt(4);
		}elseif($isNether){
			// Nether Fortress & Ruined Portal loot pool
			$pool = [
				[Item::GOLD_INGOT, 0, 2, 6],
				[Item::IRON_INGOT, 0, 1, 5],
				[Item::DIAMOND, 0, 1, 3],
				[Item::NETHER_WART, 0, 2, 7],
				[Item::OBSIDIAN, 0, 2, 5],
				[Item::FLINT_AND_STEEL, 0, 1, 1],
				[Item::GOLDEN_SWORD, 0, 1, 1],
				[Item::GOLDEN_CHESTPLATE, 0, 1, 1],
				[Item::BLAZE_ROD, 0, 1, 3],
				[Item::GLOWSTONE_DUST, 0, 2, 6],
				[Item::QUARTZ, 0, 2, 8],
				[Item::GOLDEN_APPLE, 0, 1, 1],
				[Item::SADDLE, 0, 1, 1],
			];
			$rolls = 4 + $r->nextBoundedInt(4);
		}elseif($wy < 54){
			// Underground dungeon / desert temple vault loot
			$pool = [
				[Item::IRON_INGOT, 0, 1, 4],
				[Item::GOLD_INGOT, 0, 1, 3],
				[Item::BONE, 0, 2, 6],
				[Item::GUNPOWDER, 0, 1, 5],
				[Item::STRING, 0, 2, 6],
				[Item::BREAD, 0, 1, 3],
				[Item::ARROW, 0, 3, 10],
				[Item::REDSTONE, 0, 2, 6],
				[Item::EMERALD, 0, 1, 2],
				[Item::DIAMOND, 0, 1, 2],
				[Item::GOLDEN_APPLE, 0, 1, 1],
				[Item::SADDLE, 0, 1, 1],
			];
			$rolls = 4 + $r->nextBoundedInt(4);
		}else{
			// Surface village blacksmith / igloo / camp ruin supplies
			$pool = [
				[Item::BREAD, 0, 1, 4],
				[Item::APPLE, 0, 1, 4],
				[Item::COAL, 0, 2, 7],
				[Item::IRON_INGOT, 0, 1, 4],
				[Item::GOLD_INGOT, 0, 1, 2],
				[Item::TORCH, 0, 2, 8],
				[Item::IRON_PICKAXE, 0, 1, 1],
				[Item::IRON_SWORD, 0, 1, 1],
				[Item::IRON_HELMET, 0, 1, 1],
				[Item::SAPLING, 0, 1, 3],
				[Item::BOOK, 0, 1, 3],
				[Item::WHEAT, 0, 2, 5],
			];
			$rolls = 3 + $r->nextBoundedInt(4);
		}

		$size = $inv->getSize();
		for($i = 0; $i < $rolls; ++$i){
			$entry = $pool[$r->nextBoundedInt(count($pool))];
			$count = $entry[2] === $entry[3] ? $entry[2] : $r->nextRange($entry[2], $entry[3]);
			$item = ItemFactory::get($entry[0], $entry[1], $count);
			$slot = $r->nextBoundedInt($size);
			$inv->setItem($slot, $item);
		}
	}
}
