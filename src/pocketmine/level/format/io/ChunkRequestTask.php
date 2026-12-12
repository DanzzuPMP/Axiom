<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\level\format\io;

use Axiom\Security\AntiCheatManager;
use pocketmine\block\Block;
use pocketmine\block\BlockIds;
use pocketmine\network\mcpe\protocol\ProtocolInfo;
use pocketmine\network\mcpe\protocol\types\DimensionIds;
use pocketmine\math\Vector3;
use pocketmine\thread\NonThreadSafeValue;
use pocketmine\level\format\Chunk;
use pocketmine\level\Level;
use pocketmine\block\BlockFactory;
use pocketmine\network\mcpe\protocol\BatchPacket;
use pocketmine\network\mcpe\protocol\LevelChunkPacket;
use pocketmine\network\mcpe\protocol\PacketPool;
use pocketmine\network\mcpe\protocol\types\ChunkPosition;
use pocketmine\network\mcpe\multiversion\block\BlockPalette;
use pocketmine\network\mcpe\multiversion\block\palettes\Palette;
use pocketmine\scheduler\AsyncTask;
use pocketmine\Server;
use pocketmine\tile\Banner;
use pocketmine\tile\EnderChest;
use pocketmine\tile\ShulkerBox;
use pocketmine\tile\Spawnable;
use function assert;
use function strlen;

class ChunkRequestTask extends AsyncTask{
	private static bool $workerBlockFactoryReady = false;
	private static array $workerPaletteReady = [];

	protected $levelId;
	protected $chunk;
	protected $chunkX;
	protected $chunkZ;
	protected $dimensionId;
    protected $tiles;
	protected $palette;
	protected $compressionLevel;
	protected $protocol;
	protected $levelChunkPacketId;
	protected $obfuscate;
	protected int $antiXrayMode;

	public function __construct(Level $level, int $chunkX, int $chunkZ, int $dimensionId, Chunk $chunk, int $protocol, $obfuscate){
		$this->levelId = $level->getId();
		$this->compressionLevel = $level->getServer()->networkCompressionLevel;

        $this->obfuscate = $obfuscate;
		$this->antiXrayMode = AntiCheatManager::getAntiXrayMode();
		$this->chunkX = $chunkX;
		$this->chunkZ = $chunkZ;
		$this->dimensionId = $dimensionId;
		$this->chunk = $chunk->fastSerialize();

        $tiles = "";
		foreach($chunk->getTiles() as $tile){
			if($tile instanceof Spawnable){
				if($protocol < ProtocolInfo::PROTOCOL_90 && ($tile instanceof Banner || $tile instanceof EnderChest || $tile instanceof ShulkerBox)){
					continue;
				}
				$tiles .= $tile->getProtocolSerializedSpawnCompound($protocol);
			}
		}
        $this->tiles = $tiles;

		$this->palette = new NonThreadSafeValue(BlockPalette::getPalette($protocol));

		$this->protocol = $protocol;

		$this->levelChunkPacketId = PacketPool::getPacketIdByMagic(LevelChunkPacket::NETWORK_ID, $protocol);
	}

	public function onRun() : void{
		if(!self::$workerBlockFactoryReady){
			BlockFactory::init();
			self::$workerBlockFactoryReady = true;
		}

	    $chunk = Chunk::fastDeserialize($this->chunk);
		$dimensionId = $this->dimensionId;

        $protocol = $this->protocol;

        if($this->obfuscate){
            self::obfuscateChunk($chunk, $dimensionId, $this->antiXrayMode);
        }

		if(($palette = $this->palette->deserialize()) !== null){
			BlockPalette::addPalette($palette, $protocol);
		    $legacyToRuntime = function(int $blockId, int $meta) use ($palette) : int{
			    return $palette::toStaticRuntimeId($blockId, $meta);
		    };
		}elseif($protocol >= \pocketmine\network\mcpe\protocol\ProtocolInfo::PROTOCOL_2193){
			$paletteClass = $protocol >= \pocketmine\network\mcpe\protocol\ProtocolInfo::PROTOCOL_2259
				? \pocketmine\network\mcpe\multiversion\block\palettes\BlockPalette2259::class
				: \pocketmine\network\mcpe\multiversion\block\palettes\BlockPalette2225::class;
			if(!isset(self::$workerPaletteReady[$paletteClass])){
				$paletteClass::init();
				self::$workerPaletteReady[$paletteClass] = true;
			}
			$legacyToRuntime = function(int $blockId, int $meta) use ($paletteClass) : int{
				return $paletteClass::toStaticRuntimeId($blockId, $meta);
			};
		}

	    $pk = LevelChunkPacket::withoutCache(
	        new ChunkPosition($this->chunkX, $this->chunkZ),
	        LevelChunkPacket::ORDER_COLUMNS,
	        $dimensionId,
	        $chunk->getSubChunkSendCount($dimensionId, $protocol),
	        $chunk->networkSerialize($protocol, $dimensionId, $legacyToRuntime ?? null) . $this->tiles
	    );
		$pk->setPacketIdToSend($this->levelChunkPacketId);
	    $pk->setProtocol($protocol);

	    $batch = new BatchPacket();
	    $batch->setProtocol($protocol);
	    $batch->addPacket($pk);
	    $batch->setCompressionLevel($this->compressionLevel);
	    $batch->encode();

        $this->setResult($batch->buffer);
	}

	public function onCompletion(Server $server){
		$level = $server->getLevel($this->levelId);
		if($level instanceof Level){
			if($this->hasResult()){
			    $buffer = $this->getResult();
			    $protocol = $this->protocol;

			    $batch = new BatchPacket($buffer);
			   	assert(strlen($batch->buffer) > 0);
			    $batch->setProtocol($protocol);
			    $batch->isEncoded = true;

				$level->chunkRequestCallback($this->chunkX, $this->chunkZ, $protocol, $batch);
			}else{
				$server->getLogger()->error("Chunk request (protocol: {$this->protocol}) for world #" . $this->levelId . ", x=" . $this->chunkX . ", z=" . $this->chunkZ . " doesn't have any result data");
			}
		}else{
			$server->getLogger()->debug("Dropped chunk task due to world not loaded");
		}
	}

    public static function obfuscateChunk(Chunk $chunk, int $dimensionId = DimensionIds::OVERWORLD, int $mode = 2): void{
        $maxSub = $dimensionId === DimensionIds::NETHER ? 7 : 8;
        $coverId = $dimensionId === DimensionIds::NETHER ? BlockIds::NETHERRACK : BlockIds::STONE;
        $chunkX = $chunk->getX();
        $chunkZ = $chunk->getZ();
        for($yy = 0; $yy <= $maxSub; $yy++){
            $subchunk = $chunk->getSubChunk($yy);
            if($subchunk->isEmpty(false)){
                continue;
            }
            for($x = 1; $x < 15; $x++){
                $wx = ($chunkX << 4) + $x;
                for($z = 1; $z < 15; $z++){
                    $wz = ($chunkZ << 4) + $z;
                    for($y = 1; $y < 15; $y++){
                        $wy = ($yy << 4) + $y;
                        $id = $subchunk->getBlockId($x, $y, $z);
                        $isTargetOre = isset(AntiCheatManager::HIDDEN_ORES[$id]);
                        $isCoverRock = ($id === $coverId);
                        if(!$isTargetOre && (!$isCoverRock || $mode < 2)){
                            continue;
                        }
                        if(
                            !isset(AntiCheatManager::OPAQUE_COVER_ROCKS[$subchunk->getBlockId($x - 1, $y, $z)]) ||
                            !isset(AntiCheatManager::OPAQUE_COVER_ROCKS[$subchunk->getBlockId($x + 1, $y, $z)]) ||
                            !isset(AntiCheatManager::OPAQUE_COVER_ROCKS[$subchunk->getBlockId($x, $y - 1, $z)]) ||
                            !isset(AntiCheatManager::OPAQUE_COVER_ROCKS[$subchunk->getBlockId($x, $y + 1, $z)]) ||
                            !isset(AntiCheatManager::OPAQUE_COVER_ROCKS[$subchunk->getBlockId($x, $y, $z - 1)]) ||
                            !isset(AntiCheatManager::OPAQUE_COVER_ROCKS[$subchunk->getBlockId($x, $y, $z + 1)])
                        ){
                            continue;
                        }
                        if($isTargetOre){
                            $subchunk->setBlock($x, $y, $z, $coverId, 0);
                        }elseif(((($wx * 73856093) ^ ($wy * 19349663) ^ ($wz * 83492791)) & 7) === 0){
                            $decoy = AntiCheatManager::pickDecoyOre($wx, $wy, $wz, $dimensionId);
                            if($decoy !== $coverId){
                                $subchunk->setBlock($x, $y, $z, $decoy, 0);
                            }
                        }
                    }
                }
            }
        }
    }
}

/* Based on PocketMine-MP (LGPL-3.0) */
