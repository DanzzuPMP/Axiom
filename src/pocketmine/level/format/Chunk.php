<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\level\format;

use InvalidArgumentException;
use pocketmine\block\Block;
use pocketmine\block\BlockFactory;
use pocketmine\entity\Entity;
use pocketmine\level\biome\Biome;
use pocketmine\level\Level;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\StringTag;
use pocketmine\network\mcpe\chunk\ChunkConverter;
use pocketmine\network\mcpe\protocol\ProtocolInfo;
use pocketmine\network\mcpe\protocol\types\DimensionIds;
use pocketmine\Player;
use pocketmine\tile\Tile;
use pocketmine\utils\AssumptionFailedError;
use pocketmine\utils\Binary;
use pocketmine\utils\BinaryStream;
use pocketmine\utils\Utils;
use pocketmine\world\format\PalettedBlockArray;
use Closure;
use SplFixedArray;
use Throwable;
use function array_fill;
use function array_filter;
use function array_flip;
use function array_values;
use function assert;
use function chr;
use function count;
use function file_get_contents;
use function is_array;
use function json_decode;
use function ord;
use function pack;
use function str_repeat;
use function strlen;
use function unpack;

class Chunk{

	public const MAX_SUBCHUNKS = 16;

	protected $x;
	protected $z;

	protected $hasChanged = false;

	protected $isInit = false;

	protected $lightPopulated = false;
	protected $terrainGenerated = false;
	protected $terrainPopulated = false;

	protected $height = Chunk::MAX_SUBCHUNKS;

	protected $subChunks;

	protected $emptySubChunk;

	protected $tiles = [];
	protected $tileList = [];

	protected $entities = [];

	protected $heightMap;

	protected $biomeIds;

	protected $NBTtiles = [];

	protected $NBTentities = [];

	public function __construct(int $chunkX, int $chunkZ, array $subChunks = [], array $entities = [], array $tiles = [], string $biomeIds = "", array $heightMap = []){
		$this->x = $chunkX;
		$this->z = $chunkZ;

		$this->height = Chunk::MAX_SUBCHUNKS; 

		$this->subChunks = new SplFixedArray($this->height);
		$this->emptySubChunk = EmptySubChunk::getInstance();

		foreach($this->subChunks as $y => $null){
			$this->subChunks[$y] = $subChunks[$y] ?? $this->emptySubChunk;
		}

		if(count($heightMap) === 256){
			$this->heightMap = SplFixedArray::fromArray($heightMap);
		}else{
			assert(count($heightMap) === 0, "Wrong HeightMap value count, expected 256, got " . count($heightMap));
			$val = ($this->height * 16);
			$this->heightMap = SplFixedArray::fromArray(array_fill(0, 256, $val));
		}

		if(strlen($biomeIds) === 256){
			$this->biomeIds = $biomeIds;
		}else{
			assert($biomeIds === "", "Wrong BiomeIds value count, expected 256, got " . strlen($biomeIds));
			$this->biomeIds = str_repeat("\x00", 256);
		}

		$this->NBTtiles = $tiles;
		$this->NBTentities = $entities;
	}

	public function getX() : int{
		return $this->x;
	}

	public function getZ() : int{
		return $this->z;
	}

	public function setX(int $x){
		$this->x = $x;
	}

	public function setZ(int $z){
		$this->z = $z;
	}

	public function getHeight() : int{
		return $this->height;
	}

	public function getFullBlock(int $x, int $y, int $z) : int{
		return $this->getSubChunk($y >> 4)->getFullBlock($x, $y & 0x0f, $z);
	}

	public function setBlock(int $x, int $y, int $z, ?int $blockId = null, ?int $meta = null) : bool{
		if($this->getSubChunk($y >> 4, true)->setBlock($x, $y & 0x0f, $z, $blockId, $meta)){
			$this->hasChanged = true;
			return true;
		}
		return false;
	}

	public function getBlockId(int $x, int $y, int $z) : int{
		return $this->getSubChunk($y >> 4)->getBlockId($x, $y & 0x0f, $z);
	}

	public function setBlockId(int $x, int $y, int $z, int $id){
		if($this->getSubChunk($y >> 4, true)->setBlockId($x, $y & 0x0f, $z, $id)){
			$this->hasChanged = true;
		}
	}

	public function getBlockData(int $x, int $y, int $z) : int{
		return $this->getSubChunk($y >> 4)->getBlockData($x, $y & 0x0f, $z);
	}

	public function setBlockData(int $x, int $y, int $z, int $data){
		if($this->getSubChunk($y >> 4, true)->setBlockData($x, $y & 0x0f, $z, $data)){
			$this->hasChanged = true;
		}
	}

	public function getBlockSkyLight(int $x, int $y, int $z) : int{
		return $this->getSubChunk($y >> 4)->getBlockSkyLight($x, $y & 0x0f, $z);
	}

	public function setBlockSkyLight(int $x, int $y, int $z, int $level){
		if($this->getSubChunk($y >> 4, true)->setBlockSkyLight($x, $y & 0x0f, $z, $level)){
			$this->hasChanged = true;
		}
	}

	public function setAllBlockSkyLight(int $level){
		$char = chr(($level & 0x0f) | ($level << 4));
		$data = str_repeat($char, 2048);
		for($y = $this->getHighestSubChunkIndex(); $y >= 0; --$y){
			$this->getSubChunk($y, true)->setBlockSkyLightArray($data);
		}
	}

	public function getBlockLight(int $x, int $y, int $z) : int{
		return $this->getSubChunk($y >> 4)->getBlockLight($x, $y & 0x0f, $z);
	}

	public function setBlockLight(int $x, int $y, int $z, int $level){
		if($this->getSubChunk($y >> 4, true)->setBlockLight($x, $y & 0x0f, $z, $level)){
			$this->hasChanged = true;
		}
	}

	public function setAllBlockLight(int $level){
		$char = chr(($level & 0x0f) | ($level << 4));
		$data = str_repeat($char, 2048);
		for($y = $this->getHighestSubChunkIndex(); $y >= 0; --$y){
			$this->getSubChunk($y, true)->setBlockLightArray($data);
		}
	}

	public function getHighestBlockAt(int $x, int $z) : int{
		$index = $this->getHighestSubChunkIndex();
		if($index === -1){
			return -1;
		}

		for($y = $index; $y >= 0; --$y){
			$height = $this->getSubChunk($y)->getHighestBlockAt($x, $z) | ($y << 4);
			if($height !== -1){
				return $height;
			}
		}

		return -1;
	}

	public function getMaxY() : int{
		return ($this->getHighestSubChunkIndex() << 4) | 0x0f;
	}

	public function getHeightMap(int $x, int $z) : int{
		return $this->heightMap[($z << 4) | $x];
	}

	public function setHeightMap(int $x, int $z, int $value){
		$this->heightMap[($z << 4) | $x] = $value;
	}

	public function recalculateHeightMap(){
		for($z = 0; $z < 16; ++$z){
			for($x = 0; $x < 16; ++$x){
				$this->recalculateHeightMapColumn($x, $z);
			}
		}
	}

	public function recalculateHeightMapColumn(int $x, int $z) : int{
		$max = $this->getHighestBlockAt($x, $z);
		for($y = $max; $y >= 0; --$y){
			if(BlockFactory::$lightFilter[$id = $this->getBlockId($x, $y, $z)] > 1 or BlockFactory::$diffusesSkyLight[$id]){
				break;
			}
		}

		$this->setHeightMap($x, $z, $y + 1);
		return $y + 1;
	}

	public function populateSkyLight(){
		$maxY = $this->getMaxY();

		$this->setAllBlockSkyLight(0);
		$this->setAllBlockLight(0);

		$minActiveY = $maxY;
		$maxActiveY = 0;

		for($x = 0; $x < 16; ++$x){
			for($z = 0; $z < 16; ++$z){
				$heightMap = $this->getHeightMap($x, $z);
				if($heightMap > $maxActiveY){
					$maxActiveY = $heightMap;
				}
				if($heightMap < $minActiveY){
					$minActiveY = $heightMap;
				}

				for($y = $maxY; $y >= $heightMap; --$y){
					$this->setBlockSkyLight($x, $y, $z, 15);
				}

				$light = 15;
				for(; $y >= 0; --$y){
					if($light > 0){
						$light -= BlockFactory::$lightFilter[$this->getBlockId($x, $y, $z)];
						if($light <= 0){
							break;
						}
					}
					$this->setBlockSkyLight($x, $y, $z, $light);
				}
			}
		}

		// Diffuse daylight horizontally into overhangs, arches, doorways, and beneath tree canopies
		$bandBottom = max(1, $minActiveY - 12);
		$bandTop = min($maxY - 1, $maxActiveY + 2);
		$skyGrid = [];
		$filterGrid = [];
		for($x = 0; $x < 16; ++$x){
			for($z = 0; $z < 16; ++$z){
				for($y = $bandBottom; $y <= $bandTop; ++$y){
					$id = $this->getBlockId($x, $y, $z);
					$filterGrid[$x][$z][$y] = BlockFactory::$lightFilter[$id];
					$skyGrid[$x][$z][$y] = $this->getBlockSkyLight($x, $y, $z);
				}
			}
		}
		for($pass = 0; $pass < 5; ++$pass){
			for($x = 0; $x < 16; ++$x){
				for($z = 0; $z < 16; ++$z){
					for($y = $bandBottom; $y <= $bandTop; ++$y){
						$f = $filterGrid[$x][$z][$y];
						if($f >= 15){
							continue;
						}
						$best = $skyGrid[$x][$z][$y];
						if($x > 0 && $skyGrid[$x - 1][$z][$y] - $f > $best) $best = $skyGrid[$x - 1][$z][$y] - $f;
						if($x < 15 && $skyGrid[$x + 1][$z][$y] - $f > $best) $best = $skyGrid[$x + 1][$z][$y] - $f;
						if($z > 0 && $skyGrid[$x][$z - 1][$y] - $f > $best) $best = $skyGrid[$x][$z - 1][$y] - $f;
						if($z < 15 && $skyGrid[$x][$z + 1][$y] - $f > $best) $best = $skyGrid[$x][$z + 1][$y] - $f;
						if($y < $bandTop && $skyGrid[$x][$z][$y + 1] - $f > $best) $best = $skyGrid[$x][$z][$y + 1] - $f;
						if($y > $bandBottom && $skyGrid[$x][$z][$y - 1] - $f > $best) $best = $skyGrid[$x][$z][$y - 1] - $f;
						if($best > $skyGrid[$x][$z][$y]){
							$skyGrid[$x][$z][$y] = $best;
						}
					}
				}
			}
		}
		for($x = 0; $x < 16; ++$x){
			for($z = 0; $z < 16; ++$z){
				for($y = $bandBottom; $y <= $bandTop; ++$y){
					$v = $skyGrid[$x][$z][$y];
					if($v > 0){
						$this->setBlockSkyLight($x, $y, $z, $v);
					}
				}
			}
		}

		// Populate initial block light from exposed placed emitters (torches, lanterns, glowstone, end rods, lava surface)
		$blockLights = [];
		$visited = [];
		$subCount = min(16, count($this->subChunks));
		for($sy = 0; $sy < $subCount; ++$sy){
			$sub = $this->subChunks[$sy];
			if($sub->isEmpty(false)){
				continue;
			}
			$layers = $sub->getBlockLayers();
			if(!isset($layers[0])){
				continue;
			}
			$hasEmitter = false;
			foreach($layers[0]->getPalette() as $entry){
				$eid = $entry >> Block::INTERNAL_METADATA_BITS;
				if((BlockFactory::$light[$eid] ?? 0) > 0){
					$hasEmitter = true;
					break;
				}
			}
			if(!$hasEmitter){
				continue;
			}
			$baseY = $sy << 4;
			for($x = 0; $x < 16; ++$x){
				for($z = 0; $z < 16; ++$z){
					for($ly = 0; $ly < 16; ++$ly){
						$id = $sub->getBlockId($x, $ly, $z);
						$em = BlockFactory::$light[$id] ?? 0;
						if($em <= 0){
							continue;
						}
						$wy = $baseY + $ly;
						$this->setBlockLight($x, $wy, $z, $em);
						// Only propagate BFS outward when adjacent to non-opaque block with lower light
						$hasTransparentNeighbor =
							($x > 0 && (BlockFactory::$lightFilter[$sub->getBlockId($x - 1, $ly, $z)] ?? 15) < 15 && (BlockFactory::$light[$sub->getBlockId($x - 1, $ly, $z)] ?? 0) < $em) ||
							($x < 15 && (BlockFactory::$lightFilter[$sub->getBlockId($x + 1, $ly, $z)] ?? 15) < 15 && (BlockFactory::$light[$sub->getBlockId($x + 1, $ly, $z)] ?? 0) < $em) ||
							($z > 0 && (BlockFactory::$lightFilter[$sub->getBlockId($x, $ly, $z - 1)] ?? 15) < 15 && (BlockFactory::$light[$sub->getBlockId($x, $ly, $z - 1)] ?? 0) < $em) ||
							($z < 15 && (BlockFactory::$lightFilter[$sub->getBlockId($x, $ly, $z + 1)] ?? 15) < 15 && (BlockFactory::$light[$sub->getBlockId($x, $ly, $z + 1)] ?? 0) < $em) ||
							($wy < $maxY && (BlockFactory::$lightFilter[$this->getBlockId($x, $wy + 1, $z)] ?? 15) < 15 && (BlockFactory::$light[$this->getBlockId($x, $wy + 1, $z)] ?? 0) < $em) ||
							($wy > 0 && (BlockFactory::$lightFilter[$this->getBlockId($x, $wy - 1, $z)] ?? 15) < 15 && (BlockFactory::$light[$this->getBlockId($x, $wy - 1, $z)] ?? 0) < $em);
						if($hasTransparentNeighbor){
							$visited[($x << 12) | ($z << 8) | $wy] = $em;
							$blockLights[] = [$x, $wy, $z, $em];
						}
					}
				}
			}
		}
		if(!empty($blockLights)){
			$queue = $blockLights;
			$head = 0;
			while($head < count($queue)){
				[$lx, $ly, $lz, $lvl] = $queue[$head++];
				if($lvl <= 1){
					continue;
				}
				foreach([[-1, 0, 0], [1, 0, 0], [0, -1, 0], [0, 1, 0], [0, 0, -1], [0, 0, 1]] as [$dx, $dy, $dz]){
					$nx = $lx + $dx;
					$ny = $ly + $dy;
					$nz = $lz + $dz;
					if($nx < 0 || $nx > 15 || $nz < 0 || $nz > 15 || $ny < 0 || $ny > $maxY){
						continue;
					}
					$nf = BlockFactory::$lightFilter[$this->getBlockId($nx, $ny, $nz)] ?? 1;
					$nextLvl = $lvl - max(1, $nf);
					if($nextLvl <= 0){
						continue;
					}
					$key = ($nx << 12) | ($nz << 8) | $ny;
					if(($visited[$key] ?? 0) >= $nextLvl){
						continue;
					}
					if($this->getBlockLight($nx, $ny, $nz) < $nextLvl){
						$this->setBlockLight($nx, $ny, $nz, $nextLvl);
					}
					$visited[$key] = $nextLvl;
					if($nextLvl > 1){
						$queue[] = [$nx, $ny, $nz, $nextLvl];
					}
				}
			}
		}
	}

	public function getBiomeId(int $x, int $z) : int{
		return ord($this->biomeIds[($z << 4) | $x]);
	}

	public function setBiomeId(int $x, int $z, int $biomeId){
		$this->hasChanged = true;
		$this->biomeIds[($z << 4) | $x] = chr($biomeId & 0xff);
	}

	public function getBlockSkyLightColumn(int $x, int $z) : string{
		$result = "";
		foreach($this->subChunks as $subChunk){
			$result .= $subChunk->getBlockSkyLightColumn($x, $z);
		}
		return $result;
	}

	public function getBlockLightColumn(int $x, int $z) : string{
		$result = "";
		foreach($this->subChunks as $subChunk){
			$result .= $subChunk->getBlockLightColumn($x, $z);
		}
		return $result;
	}

	public function isLightPopulated() : bool{
		return $this->lightPopulated;
	}

	public function setLightPopulated(bool $value = true){
		$this->lightPopulated = $value;
	}

	public function isPopulated() : bool{
		return $this->terrainPopulated;
	}

	public function setPopulated(bool $value = true){
		$this->terrainPopulated = $value;
	}

	public function isGenerated() : bool{
		return $this->terrainGenerated;
	}

	public function setGenerated(bool $value = true){
		$this->terrainGenerated = $value;
	}

	public function addEntity(Entity $entity){
		if($entity->isClosed()){
			throw new InvalidArgumentException("Attempted to add a garbage closed Entity to a chunk");
		}
		$this->entities[$entity->getId()] = $entity;
		if(!($entity instanceof Player) and $this->isInit){
			$this->hasChanged = true;
		}
	}

	public function removeEntity(Entity $entity){
		unset($this->entities[$entity->getId()]);
		if(!($entity instanceof Player) and $this->isInit){
			$this->hasChanged = true;
		}
	}

	public function addTile(Tile $tile){
		if($tile->isClosed()){
			throw new InvalidArgumentException("Attempted to add a garbage closed Tile to a chunk");
		}
		$this->tiles[$tile->getId()] = $tile;
		if(isset($this->tileList[$index = (($tile->x & 0x0f) << 12) | (($tile->z & 0x0f) << 8) | ($tile->y & 0xff)]) and $this->tileList[$index] !== $tile){
			$this->tileList[$index]->close();
		}
		$this->tileList[$index] = $tile;
		if($this->isInit){
			$this->hasChanged = true;
		}
	}

	public function removeTile(Tile $tile){
		unset($this->tiles[$tile->getId()]);
		unset($this->tileList[(($tile->x & 0x0f) << 12) | (($tile->z & 0x0f) << 8) | ($tile->y & 0xff)]);
		if($this->isInit){
			$this->hasChanged = true;
		}
	}

	public function getEntities() : array{
		return $this->entities;
	}

	public function getSavableEntities() : array{
		return array_filter($this->entities, function(Entity $entity) : bool{ return $entity->canSaveWithChunk() and !$entity->isClosed(); });
	}

	public function getTiles() : array{
		return $this->tiles;
	}

	public function getTile(int $x, int $y, int $z){
		$index = ($x << 12) | ($z << 8) | $y;
		return $this->tileList[$index] ?? null;
	}

	public function onUnload() : void{
		foreach($this->getEntities() as $entity){
			if($entity instanceof Player){
				continue;
			}
			$entity->close();
		}

		foreach($this->getTiles() as $tile){
			$tile->close();
		}
	}

	public function initChunk(Level $level){
		if(!$this->isInit){
			$changed = false;

			$level->timings->syncChunkLoadEntitiesTimer->startTiming();
			foreach($this->NBTentities as $nbt){
				if($nbt instanceof CompoundTag){
					if(!$nbt->hasTag("id")){ 
						$changed = true;
						continue;
					}

					try{
						$entity = Entity::createEntity($nbt->getTag("id")->getValue(), $level, $nbt);
						if(!($entity instanceof Entity)){
							$changed = true;
							continue;
						}
					}catch(Throwable $t){
						$level->getServer()->getLogger()->logException($t);
						$changed = true;
						continue;
					}
				}
			}
			$this->NBTentities = [];
			$level->timings->syncChunkLoadEntitiesTimer->stopTiming();

			$level->timings->syncChunkLoadTileEntitiesTimer->startTiming();
			foreach($this->NBTtiles as $nbt){
				if($nbt instanceof CompoundTag){
					if(!$nbt->hasTag(Tile::TAG_ID, StringTag::class)){
						$changed = true;
						continue;
					}

					if(Tile::createTile($nbt->getString(Tile::TAG_ID), $level, $nbt) === null){
						$changed = true;
						continue;
					}
				}
			}

			$this->NBTtiles = [];
			$level->timings->syncChunkLoadTileEntitiesTimer->stopTiming();

			$this->hasChanged = $changed;

			$this->isInit = true;
		}
	}

	public function getBiomeIdArray() : string{
		return $this->biomeIds;
	}

	public function getHeightMapArray() : array{
		return $this->heightMap->toArray();
	}

	public function hasChanged() : bool{
		return $this->hasChanged;
	}

	public function setChanged(bool $value = true){
		$this->hasChanged = $value;
	}

	public function getSubChunk(int $y, bool $generateNew = false) : SubChunkInterface{
		if($y < 0 or $y >= $this->height){
			return $this->emptySubChunk;
		}elseif($generateNew and $this->subChunks[$y] instanceof EmptySubChunk){
			$this->subChunks[$y] = new SubChunk(Block::AIR << Block::INTERNAL_METADATA_BITS, []);
		}

		return $this->subChunks[$y];
	}

	public function setSubChunk(int $y, SubChunkInterface $subChunk = null, bool $allowEmpty = false) : bool{
		if($y < 0 or $y >= $this->height){
			return false;
		}
		if($subChunk === null or ($subChunk->isEmpty() and !$allowEmpty)){
			$this->subChunks[$y] = $this->emptySubChunk;
		}else{
			$this->subChunks[$y] = $subChunk;
		}
		$this->hasChanged = true;
		return true;
	}

	public function getSubChunks() : SplFixedArray{
		return $this->subChunks;
	}

	public function getHighestSubChunkIndex() : int{
		for($y = $this->subChunks->count() - 1; $y >= 0; --$y){
			if($this->subChunks[$y]->isEmpty(false)){
				
				continue;
			}
			break;
		}

		return $y;
	}

	public function collectGarbage() : void{
		foreach($this->subChunks as $y => $subChunk){
			if($subChunk instanceof SubChunk){
				if($subChunk->isEmpty()){
					$this->subChunks[$y] = $this->emptySubChunk;
				}else{
					$subChunk->collectGarbage();
				}
			}
		}
	}

    public static function getDimensionChunkBounds(int $dimensionId, int $playerProtocol) : array{
        if($playerProtocol >= ProtocolInfo::PROTOCOL_475){
            return match($dimensionId){
                DimensionIds::OVERWORLD => [-4, 19],
                DimensionIds::NETHER => [0, 7],
                DimensionIds::THE_END => [0, 15],
                default => throw new InvalidArgumentException("Unknown dimension ID $dimensionId"),
            };
        }elseif($playerProtocol >= ProtocolInfo::PROTOCOL_100){
            return match($dimensionId){
                DimensionIds::OVERWORLD, DimensionIds::THE_END => [0, 15],
                DimensionIds::NETHER => [0, 7],
                default => throw new InvalidArgumentException("Unknown dimension ID $dimensionId"),
            };
        }else{
            return match($dimensionId){
                DimensionIds::OVERWORLD, DimensionIds::THE_END, DimensionIds::NETHER => [0, 7],
                default => throw new InvalidArgumentException("Unknown dimension ID $dimensionId"),
            };
        }
    }

    public function getSubChunkSendCount(int $dimensionId, int $playerProtocol) : int{
        
        
        [$minSubChunkIndex, $maxSubChunkIndex] = self::getDimensionChunkBounds($dimensionId, $playerProtocol);
        for($y = $maxSubChunkIndex, $count = $maxSubChunkIndex - $minSubChunkIndex + 1; $y >= $minSubChunkIndex; --$y, --$count){
            if($this->getSubChunk($y)->isEmpty(false)){
                continue;
            }
            return $count;
        }

        return 0;
    }

	public function networkSerialize(int $playerProtocol, int $dimensionId, ?Closure $legacyToRuntime) : string{
		$stream = new BinaryStream();
		$subChunkCount = $this->getSubChunkSendCount($dimensionId, $playerProtocol);
		if($playerProtocol >= ProtocolInfo::PROTOCOL_92 && $playerProtocol < ProtocolInfo::PROTOCOL_360){
	    	$stream->putByte($subChunkCount);
		}

        [$minSubChunkIndex, $maxSubChunkIndex] = self::getDimensionChunkBounds($dimensionId, $playerProtocol);
        if($playerProtocol >= ProtocolInfo::PROTOCOL_92){
            for($writtenCount = 0, $y = $minSubChunkIndex; $writtenCount < $subChunkCount; ++$y, ++$writtenCount){
		        $this->networkSerializeSubChunk($this->getSubChunk($y), $playerProtocol, $legacyToRuntime, $stream);
	        }
        }else{
            $palettedBlocks = [];
            for($writtenCount = 0, $y = $minSubChunkIndex; $writtenCount < $subChunkCount; ++$y, ++$writtenCount){
                $palettedBlocks[] = $this->getSubChunk($y)->getBlockLayers()[0] ?? new PalettedBlockArray(Block::AIR);
            }

            [$blockIdArray, $blockDataArray] = ChunkConverter::convertSubChunkFromPaletteColumn($palettedBlocks, $playerProtocol);
            $stream->put($blockIdArray);
            $stream->put($blockDataArray);

            for($y = 0; $y < 8; $y++){
                $stream->put(ChunkConverter::unreorderNibbleArray($this->getSubChunk($y)->getBlockSkyLightArray(), "\xff"));
            }

            for($y = 0; $y < 8; $y++){
                $stream->put(ChunkConverter::unreorderNibbleArray($this->getSubChunk($y)->getBlockLightArray()));
            }
        }

		if($playerProtocol >= ProtocolInfo::PROTOCOL_475){
	        
	        $encodedBiomePalette = $this->networkSerializeBiomesAsPalette();
	        for($y = $minSubChunkIndex; $y <= $maxSubChunkIndex; ++$y){
	            $stream->put($encodedBiomePalette);
	        }
		}else{
		    if($playerProtocol < ProtocolInfo::PROTOCOL_360){
		        $stream->put(pack(($playerProtocol < ProtocolInfo::PROTOCOL_92 ? "C*" : "v*"), ...$this->heightMap));
		    }

		    $stream->put(($playerProtocol < ProtocolInfo::PROTOCOL_92 ?
		        $this->convertChunkBiomeColorsFromBiomeIds() : 
		        $this->biomeIds
		    ));
		}
		if($playerProtocol >= ProtocolInfo::PROTOCOL_92){
	    	$stream->putByte(0); 
	        
	    	if($playerProtocol < ProtocolInfo::PROTOCOL_270){
		        $stream->putVarInt(0); 
	    	}
		}elseif($playerProtocol >= ProtocolInfo::PROTOCOL_81){
		    $stream->putLInt(0); 
		}

		return $stream->getBuffer();
	}

	public function networkSerializeSubChunk(SubChunkInterface $subChunk, int $playerProtocol, ?Closure $legacyToRuntime, BinaryStream $stream) : void{
		if($legacyToRuntime === null){
		    $stream->putByte(0); 

			[$blockIdArray, $blockDataArray] = ChunkConverter::convertSubChunkFromPaletteXZY($subChunk->getBlockLayers()[0] ?? new PalettedBlockArray(Block::AIR), $playerProtocol);

		    $stream->put($blockIdArray);
		    $stream->put($blockDataArray);
		    if($playerProtocol < ProtocolInfo::PROTOCOL_130){
			    $stream->put($subChunk->getBlockSkyLightArray());
			    $stream->put($subChunk->getBlockLightArray());
		    }
	    }else{
			Utils::validateCallableSignature(function(int $blockId, int $meta) : int{}, $legacyToRuntime);

			$blockLayers = $subChunk->getBlockLayers();

			if($playerProtocol < ProtocolInfo::PROTOCOL_290){
				$stream->putByte(1); 

				$blocks = $blockLayers[0] ?? new PalettedBlockArray(Block::AIR);
               	
				if($blocks->getBitsPerBlock() === 0){
                	
                    
                	$bitsPerBlock = 1;
                	$words = str_repeat("\x00", PalettedBlockArray::getExpectedWordArraySize(1));
            	}else{
                	$bitsPerBlock = $blocks->getBitsPerBlock();
                	$words = $blocks->getWordArray();
                }
            	$stream->putByte(($bitsPerBlock << 1) | 1);
            	$stream->put($words);
            	$palette = $blocks->getPalette();

                //these LSHIFT by 1 uvarints are optimizations: the client expects zigzag varints here
            	
            	//zigzag and just shift directly.
            	$stream->putUnsignedVarInt(count($palette) << 1);
			    foreach($palette as $fullBlock){
					$block = BlockFactory::get($fullBlock >> 4, $fullBlock & 0x0f);
					$block = $block->getBlockProtocol($playerProtocol) ?? $block;

			    	$runtimeId = $legacyToRuntime($block->getId(), $block->getDamage());
			    	$stream->putUnsignedVarInt($runtimeId << 1);
				}
			}else{
				$stream->putByte(8); 
				$stream->putByte(count($blockLayers)); 

				foreach($blockLayers as $blocks){
               		
					$bitsPerBlock = $blocks->getBitsPerBlock();
					if($bitsPerBlock === 0 && $playerProtocol < ProtocolInfo::PROTOCOL_475){
						
						$bitsPerBlock = 1;
						$words = str_repeat("\x00", PalettedBlockArray::getExpectedWordArraySize(1));
					}else{
						$words = $blocks->getWordArray();
					}

					$stream->putByte(($bitsPerBlock << 1) | 1);
					$stream->put($words);
					$palette = $blocks->getPalette();

					if($bitsPerBlock !== 0 || $playerProtocol < ProtocolInfo::PROTOCOL_475){
						$stream->putUnsignedVarInt(count($palette) << 1);
					}
					foreach($palette as $fullBlock){
						$block = BlockFactory::get($fullBlock >> 4, $fullBlock & 0x0f);
						$block = $block->getBlockProtocol($playerProtocol) ?? $block;

						$runtimeId = $legacyToRuntime($block->getId(), $block->getDamage());
						$stream->putUnsignedVarInt($runtimeId << 1);
					}
				}
			}
		}
	}

	private function networkSerializeBiomesAsPalette() : string{
		static $biomeIdMap = null;
		if($biomeIdMap === null){
			$biomeIdMapRaw = file_get_contents(\pocketmine\RESOURCE_PATH . '/vanilla/biome_id_map.json');
			if($biomeIdMapRaw === false) throw new AssumptionFailedError();
			$biomeIdMapDecoded = json_decode($biomeIdMapRaw, true);
			if(!is_array($biomeIdMapDecoded)) throw new AssumptionFailedError();
			$biomeIdMap = array_flip($biomeIdMapDecoded);
		}
		$biomePalette = new PalettedBlockArray($this->getBiomeId(0, 0));
		for($x = 0; $x < 16; ++$x){
			for($z = 0; $z < 16; ++$z){
				$biomeId = $this->getBiomeId($x, $z);
				if(!isset($biomeIdMap[$biomeId])){
					
					$biomeId = Biome::OCEAN;
				}
				for($y = 0; $y < 16; ++$y){
					$biomePalette->set($x, $y, $z, $biomeId);
				}
			}
		}

		$biomePaletteBitsPerBlock = $biomePalette->getBitsPerBlock();
		$encodedBiomePalette =
			chr(($biomePaletteBitsPerBlock << 1) | 1) . 
			$biomePalette->getWordArray();

		//these LSHIFT by 1 uvarints are optimizations: the client expects zigzag varints here
		
		//zigzag and just shift directly.
		$biomePaletteArray = $biomePalette->getPalette();
		if($biomePaletteBitsPerBlock !== 0){
			$encodedBiomePalette .= Binary::writeUnsignedVarInt(count($biomePaletteArray) << 1);
		}
		foreach($biomePaletteArray as $p){
			$encodedBiomePalette .= Binary::writeUnsignedVarInt($p << 1);
		}

		return $encodedBiomePalette;
	}

    public function convertChunkBiomeColorsFromBiomeIds() : string{
		static $biomeColorMap = null;
		if($biomeColorMap === null){
			$biomeColorMapRaw = file_get_contents(\pocketmine\RESOURCE_PATH . '/vanilla/biome_color_map.json');
			if($biomeColorMapRaw === false) throw new AssumptionFailedError();
			$biomeColorMapDecoded = json_decode($biomeColorMapRaw, true);
			if(!is_array($biomeColorMapDecoded)) throw new AssumptionFailedError();
			$biomeColorMap = $biomeColorMapDecoded;
		}

        $result = [];
        for($i = 0; $i < 256; $i++){
            $result[$i] = $biomeColorMap[$this->biomeIds[$i]] ?? 0x8DB371; 
        }

        return pack('N*', ...$result);
    }

	public function fastSerialize() : string{
		$stream = new BinaryStream();
		$stream->putInt($this->x);
		$stream->putInt($this->z);
		$stream->putByte(($this->lightPopulated ? 4 : 0) | ($this->terrainPopulated ? 2 : 0) | ($this->terrainGenerated ? 1 : 0));
		if($this->terrainGenerated){
			
			$count = 0;
			$subChunks = "";
			foreach($this->subChunks as $y => $subChunk){
				++$count;
				$subChunks .= chr($y);
				$newStream = new BinaryStream();
				$newStream->putInt($subChunk->getEmptyBlockId());
				$layers = $subChunk->getBlockLayers();
				$newStream->putByte(count($layers));
				foreach($layers as $blocks){
					$wordArray = $blocks->getWordArray();
					$palette = $blocks->getPalette();
		
					$newStream->putByte($blocks->getBitsPerBlock());
					$newStream->put($wordArray);
					$serialPalette = pack("L*", ...$palette);
					$newStream->putInt(strlen($serialPalette));
					$newStream->put($serialPalette);
				}
				$subChunks .= $newStream->getBuffer();
				if($this->lightPopulated){
					$subChunks .= $subChunk->getBlockSkyLightArray() . $subChunk->getBlockLightArray();
				}
			}
			$stream->putByte($count);
			$stream->put($subChunks);

			
			$stream->put($this->biomeIds);
			if($this->lightPopulated){
				$stream->put(pack("v*", ...$this->heightMap));
			}
		}

		return $stream->getBuffer();
	}

	public static function fastDeserialize(string $data) : Chunk{
		$stream = new BinaryStream($data);

		$x = $stream->getInt();
		$z = $stream->getInt();
		$flags = $stream->getByte();
		$lightPopulated = (bool) ($flags & 4);
		$terrainPopulated = (bool) ($flags & 2);
		$terrainGenerated = (bool) ($flags & 1);

		$subChunks = [];
		$biomeIds = "";
		$heightMap = [];
		if($terrainGenerated){
			$count = $stream->getByte();
			for($y = 0; $y < $count; ++$y){
				$y = $stream->getByte();

				$airBlockId = $stream->getInt();

				$layers = [];
				for($i = 0, $layerCount = $stream->getByte(); $i < $layerCount; ++$i){
					$bitsPerBlock = $stream->getByte();
					$words = $stream->get(PalettedBlockArray::getExpectedWordArraySize($bitsPerBlock));
					$unpackedPalette = unpack("L*", $stream->get($stream->getInt())); 
					$palette = array_values($unpackedPalette);

					$layers[] = PalettedBlockArray::fromData($bitsPerBlock, $words, $palette);
				}

				$subChunks[$y] = new SubChunk(
					$airBlockId,
					$layers,
					$lightPopulated ? $stream->get(2048) : "", 
					$lightPopulated ? $stream->get(2048) : "" 
				);
			}

			$biomeIds = $stream->get(256);
			if($lightPopulated){
				$heightMap = array_values(unpack("v*", $stream->get(512)));
			}
		}

		$chunk = new Chunk($x, $z, $subChunks, [], [], $biomeIds, $heightMap);
		$chunk->setGenerated($terrainGenerated);
		$chunk->setPopulated($terrainPopulated);
		$chunk->setLightPopulated($lightPopulated);

		return $chunk;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
