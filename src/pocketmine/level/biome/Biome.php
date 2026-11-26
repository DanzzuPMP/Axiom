<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\level\biome;

use pocketmine\block\Block;
use pocketmine\entity\Animal;
use pocketmine\entity\Creature;
use pocketmine\entity\CreatureType;
use pocketmine\entity\hostile\Creeper;
use pocketmine\entity\hostile\Skeleton;
use pocketmine\entity\hostile\Slime;
use pocketmine\entity\hostile\Spider;
use pocketmine\entity\hostile\Zombie;
use pocketmine\entity\Monster;
use pocketmine\entity\passive\Chicken;
use pocketmine\entity\passive\Cow;
use pocketmine\entity\passive\Pig;
use pocketmine\entity\passive\Sheep;
use pocketmine\entity\passive\Squid;
use pocketmine\entity\WaterAnimal;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\populator\Flower;
use pocketmine\level\generator\populator\Populator;
use pocketmine\utils\Random;
use SplFixedArray;

abstract class Biome{

	public const OCEAN = 0;
	public const PLAINS = 1;
	public const DESERT = 2;
	public const MOUNTAINS = 3;
	public const FOREST = 4;
	public const TAIGA = 5;
	public const SWAMP = 6;
	public const RIVER = 7;

	public const HELL = 8;
	public const END = 9;

	public const ICE_PLAINS = 12;

	public const SMALL_MOUNTAINS = 20;

	public const BIRCH_FOREST = 27;

	public const MAX_BIOMES = 256;

	private static $biomes;

	private $id;
	private $registered = false;

	private $populators = [];

	private $minElevation;
	private $maxElevation;

	private $groundCover = [];

	protected $rainfall = 0.5;
	protected $temperature = 0.5;

	protected $spawnableMonsterList = [];
	protected $spawnableCreatureList = [];
	protected $spawnableWaterCreatureList = [];
	protected $spawnableCaveCreatureList = [];

	public function __construct(){
		$this->spawnableCreatureList[] = new SpawnListEntry(Sheep::class, 12, 4, 4);
		
		$this->spawnableCreatureList[] = new SpawnListEntry(Pig::class, 10, 4, 4);
		$this->spawnableCreatureList[] = new SpawnListEntry(Chicken::class, 10, 4, 4);
		$this->spawnableCreatureList[] = new SpawnListEntry(Cow::class, 8, 4, 4);
		$this->spawnableMonsterList[] = new SpawnListEntry(Spider::class, 100, 4, 4);
		$this->spawnableMonsterList[] = new SpawnListEntry(Zombie::class, 100, 4, 4);
		$this->spawnableMonsterList[] = new SpawnListEntry(Skeleton::class, 100, 4, 4);
		$this->spawnableMonsterList[] = new SpawnListEntry(Creeper::class, 100, 4, 4);
		$this->spawnableMonsterList[] = new SpawnListEntry(Slime::class, 100, 4, 4);
		
		
		$this->spawnableWaterCreatureList[] = new SpawnListEntry(Squid::class, 10, 4, 4);
		
	}

	protected static function register(int $id, Biome $biome){
		self::$biomes[$id] = $biome;
		$biome->setId($id);

		$flowerPopFound = false;

		foreach($biome->getPopulators() as $populator){
			if($populator instanceof Flower){
				$flowerPopFound = true;
				break;
			}
		}

		if($flowerPopFound === false){
			$flower = new Flower();
			$biome->addPopulator($flower);
		}
	}

	public static function init(){
		self::$biomes = new SplFixedArray(self::MAX_BIOMES);

		self::register(self::OCEAN, new OceanBiome());
		self::register(self::PLAINS, new PlainBiome());
		self::register(self::DESERT, new DesertBiome());
		self::register(self::MOUNTAINS, new MountainsBiome());
		self::register(self::FOREST, new ForestBiome());
		self::register(self::TAIGA, new TaigaBiome());
		self::register(self::SWAMP, new SwampBiome());
		self::register(self::RIVER, new RiverBiome());

		self::register(self::ICE_PLAINS, new IcePlainsBiome());

		self::register(self::SMALL_MOUNTAINS, new SmallMountainsBiome());
		self::register(self::HELL, new HellBiome());

		self::register(self::BIRCH_FOREST, new ForestBiome(ForestBiome::TYPE_BIRCH));
	}

	public static function getBiome(int $id) : Biome{
		if(self::$biomes[$id] === null){
			self::register($id, new UnknownBiome());
		}
		return self::$biomes[$id];
	}

	public function clearPopulators(){
		$this->populators = [];
	}

	public function addPopulator(Populator $populator){
		$this->populators[] = $populator;
	}

	public function populateChunk(ChunkManager $level, int $chunkX, int $chunkZ, Random $random){
		foreach($this->populators as $populator){
			$populator->populate($level, $chunkX, $chunkZ, $random);
		}
	}

	public function getPopulators() : array{
		return $this->populators;
	}

	public function setId(int $id){
		if(!$this->registered){
			$this->registered = true;
			$this->id = $id;
		}
	}

	public function getId() : int{
		return $this->id;
	}

	abstract public function getName() : string;

	public function getMinElevation() : int{
		return $this->minElevation;
	}

	public function getMaxElevation() : int{
		return $this->maxElevation;
	}

	public function setElevation(int $min, int $max){
		$this->minElevation = $min;
		$this->maxElevation = $max;
	}

	public function getGroundCover() : array{
		return $this->groundCover;
	}

	public function setGroundCover(array $covers){
		$this->groundCover = $covers;
	}

	public function getTemperature() : float{
		return $this->temperature;
	}

	public function getRainfall() : float{
		return $this->rainfall;
	}

	public function getSpawnableList(CreatureType $creatureType) : array{
		$entityClass = $creatureType->getCreatureClass();
		switch($entityClass){
			case WaterAnimal::class:
				return $this->spawnableWaterCreatureList;
			case Creature::class:
				return $this->spawnableCaveCreatureList;
			case Animal::class:
				return $this->spawnableCreatureList;
			case Monster::class:
				return $this->spawnableMonsterList;
		}

		return [];
	}

	public function getSpawningChance() : float{
		return 0.1;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
