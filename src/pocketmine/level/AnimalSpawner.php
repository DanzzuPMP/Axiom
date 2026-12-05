<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\level;

use Exception;
use pocketmine\block\Block;
use pocketmine\block\Leaves;
use pocketmine\block\Liquid;
use pocketmine\block\Water;
use pocketmine\entity\Animal;
use pocketmine\entity\Creature;
use pocketmine\entity\CreatureType;
use pocketmine\entity\Entity;
use pocketmine\entity\Living;
use pocketmine\entity\hostile\Blaze;
use pocketmine\entity\hostile\Enderman;
use pocketmine\entity\hostile\MagmaCube;
use pocketmine\entity\hostile\Skeleton;
use pocketmine\entity\Mob;
use pocketmine\entity\Monster;
use pocketmine\entity\SpawnPlacementTypes;
use pocketmine\entity\WaterAnimal;
use pocketmine\level\biome\Biome;
use pocketmine\level\biome\SpawnListEntry;
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\protocol\types\DimensionIds;
use pocketmine\Player;
use pocketmine\utils\Random;
use pocketmine\utils\WeightedRandomItem;
use function array_filter;
use function count;
use function is_a;
use function max;
use function min;

class AnimalSpawner{
	public const MAX_MOBS = 5000;

	public static $creatureTypes = [];

	public function __construct(){
		self::$creatureTypes[Monster::class] = new CreatureType(Monster::class, 70, Block::AIR, false);
		self::$creatureTypes[Animal::class] = new CreatureType(Animal::class, 10, Block::AIR, true);
		self::$creatureTypes[Creature::class] = new CreatureType(Creature::class, 15, Block::AIR, false);
		self::$creatureTypes[WaterAnimal::class] = new CreatureType(WaterAnimal::class, 5, Block::STILL_WATER, false);
	}

	public function findChunksForSpawning(Level $level, bool $spawnHostileMobs, bool $spawnPeacefulMobs, array $eligibleChunks) : void{
		if($spawnHostileMobs or $spawnPeacefulMobs){
			$spawn = $level->getSpawnLocation();
			$playerCount = max(1, count($level->getPlayers()));
			$server = $level->getServer();
			$dim = $level->getDimensionId();
			$passiveCap = $playerCount * ($server->mobMaxPassivePerPlayer ?? 12);
			$hostileCap = $playerCount * ($server->mobMaxHostilePerPlayer ?? 16);

			foreach(self::$creatureTypes as $creatureType){
				$isPeaceful = $creatureType->isPeacefulCreature();
				if((!$isPeaceful or $spawnPeacefulMobs) and ($isPeaceful or $spawnHostileMobs) and ($creatureType->getCreatureClass() !== Animal::class or $dim !== 0 or $level->isDayTime())){
					$a = $creatureType->getCreatureClass();
					$j4 = count(array_filter($level->getEntities(), function(Entity $entity) use ($a){
						return is_a($entity, $a);
					}));
					$dimCap = ($a === Monster::class) ? $hostileCap : $passiveCap;
					$k4 = (int) ($creatureType->getMaxSpawn() * count($eligibleChunks) / self::MAX_MOBS);
					$effectiveCap = max(1, min($dimCap, max(4, $k4)));

					if($j4 < $effectiveCap){
						foreach($eligibleChunks as $chunkHash){
							Level::getXZ($chunkHash, $cx, $cz);
							if(count($level->getChunkEntities($cx, $cz)) === 0){

								$pos = self::getRandomChunkPosition($level, $cx, $cz);
								$block = $level->getBlock($pos);

								if(!$block->isSolid() and $level->getNearestEntity($pos, 24, Player::class) === null){
									$j2 = 0;

									for($k2 = 0; $k2 < 3; ++$k2){
										$l2 = $pos->x;
										$i3 = $pos->y;
										$j3 = $pos->z;
										$entry = null;
										$s1 = $level->random->nextBoundedInt(4);

										for($l3 = 0; $l3 < $s1; ++$l3){
											$l2 += $level->random->nextBoundedInt(6) - $level->random->nextBoundedInt(6);
											$i3 += $level->random->nextBoundedInt(1) - $level->random->nextBoundedInt(1);
											$j3 += $level->random->nextBoundedInt(6) - $level->random->nextBoundedInt(6);
											$pos1 = new Vector3($l2, $i3, $j3);

											if($pos1->distanceSquared($spawn) >= 576){
												if($entry === null){
													if($dim === 1 && $a === Monster::class){
														$netherMobs = [Blaze::class, MagmaCube::class, Skeleton::class];
														$picked = $netherMobs[$level->random->nextBoundedInt(count($netherMobs))];
														$entry = new SpawnListEntry($picked, 10, 1, 2);
													}elseif($dim === 2 && $a === Monster::class){
														$entry = new SpawnListEntry(Enderman::class, 10, 1, 3);
													}else{
														$entry = $level->getSpawnListEntryForTypeAt($creatureType, $pos1);
													}

													if($entry === null){
														break;
													}
												}

												if(($dim !== 0 || $level->canCreatureTypeSpawnHere($creatureType, $entry, $pos1)) and self::canCreatureTypeSpawnAtLocation($entry->entityClass::SPAWN_PLACEMENT_TYPE, $level, $pos1)){
													$entity = null;
													try{
														$class = $entry->entityClass;
														$entity = new $class($level, Entity::createBaseNBT($pos1->add(0.5, 0, 0.5)));
													}catch(Exception $e){
														return;
													}

													if($entity instanceof Mob){
														$entity->setImmobile(!$server->mobAiEnabled);
													}

													$entity->setRotation($level->random->nextFloat() * 360, 0);

													if($entity->canSpawnHere() and count($level->getCollidingEntities($entity->getBoundingBox(), $entity)) === 0){
														
														++$j2;
														$entity->spawnToAll();

														if($j2 >= $entity->getMaxSpawnedInChunk()){
															continue 4;
														}
													}else{
														$entity->flagForDespawn();
													}
												}
											}
										}
									}
								}
							}
						}
					}
				}
			}
		}
	}

	public static function getRandomChunkPosition(Level $level, int $x, int $z){
		$i = $x * 16 + $level->random->nextBoundedInt(16);
		$j = $z * 16 + $level->random->nextBoundedInt(16);
		$surfaceY = max(1, $level->getHeightMap($i, $j) + 1);
		if($level->getDimensionId() === DimensionIds::OVERWORLD and $level->random->nextBoundedInt(10) < 6){
			return new Vector3($i, $surfaceY, $j);
		}
		$k = $surfaceY;
		if($k % 16 !== 0){
			$k = $k + 16 - ($k % 16);
		}
		$l = $level->random->nextBoundedInt($k > 0 ? $k : 256);
		return new Vector3($i, $l, $j);
	}

	public static function canCreatureTypeSpawnAtLocation(int $spawnPlacementType, Level $level, Vector3 $pos){
		$block = $level->getBlock($pos);

		if($spawnPlacementType === SpawnPlacementTypes::PLACEMENT_TYPE_IN_WATER){
			return $block instanceof Water and $level->getBlock($pos->down()) instanceof Water and !$level->getBlock($pos->up())->isSolid();
		}else{
			$block1 = $level->getBlock($pos->down());

			if(!$block1->isSolid()){
				return false;
			}else{
				$flag = $block1->getId() !== Block::BEDROCK;
				return $flag and !$block->isSolid() and !($block instanceof Liquid) and !$level->getBlock($pos->up())->isSolid();
			}
		}
	}

	public static function performChunkGeneratorSpawning(Level $level, Biome $biome, int $sourceX, int $sourceZ, int $xRange, int $zRange, Random $random){
		$list = $biome->getSpawnableList(self::$creatureTypes[Animal::class]);

		if(!empty($list)){
			while($random->nextFloat() < $biome->getSpawningChance()){
				$entry = WeightedRandomItem::getRandomItem($random, $list, WeightedRandomItem::getTotalWeight($list) + 2);
				if($entry === null) continue;

				$i = $random->nextBoundedInt($entry->minGroupCount + $random->nextBoundedInt(1 + $entry->maxGroupCount - $entry->minGroupCount));
				$j = $sourceX + $random->nextBoundedInt($xRange);
				$k = $sourceZ + $random->nextBoundedInt($zRange);
				$l = $j;
				$i1 = $k;

				for($j1 = 0; $j1 < $i; ++$j1){
					$flag = false;

					for($k1 = 0; !$flag and $k1 < 4; ++$k1){
						$pos = new Vector3($j, $level->getHeightMap($j, $k) + 1, $k);

						for(; $pos->y > 0; $pos = $pos->down()){
							$down = $level->getBlock($pos->down());

							if(!($down instanceof Leaves) and $down->isSolid()){
								break;
							}
						}

						if(self::canCreatureTypeSpawnAtLocation(SpawnPlacementTypes::PLACEMENT_TYPE_ON_GROUND, $level, $pos)){
							$entity = null;

							try{
								$class = $entry->entityClass;
								$entity = new $class($level, Entity::createBaseNBT($pos->add(0.5, 0, 0.5)));
							}catch(Exception $e){
								continue;
							}

							if($entity instanceof Mob){
								$entity->setImmobile(false);
							}

							$entity->setRotation($random->nextFloat() * 360, 0);
							$entity->spawnToAll();
							
							$flag = true;
						}

						$j += $random->nextBoundedInt(5) - $random->nextBoundedInt(5);

						for($k += $random->nextBoundedInt(5) - $random->nextBoundedInt(5); $j < $sourceX or $j >= $sourceX + $xRange or $k < $sourceZ or $k >= $sourceZ + $zRange; $k = $i1 + $random->nextBoundedInt(5) - $random->nextBoundedInt(5)){
							$j = $l + $random->nextBoundedInt(5) - $random->nextBoundedInt(5);
						}
					}
				}
			}
		}
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
