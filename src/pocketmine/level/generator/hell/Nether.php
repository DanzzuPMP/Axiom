<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\level\generator\hell;

use pocketmine\block\Block;
use pocketmine\level\biome\Biome;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\Generator;
use pocketmine\level\generator\noise\Simplex;
use pocketmine\level\generator\object\OreType;
use pocketmine\level\generator\populator\ClippedChunkManager;
use pocketmine\level\generator\populator\NetherStructurePopulator;
use pocketmine\level\generator\populator\Ore;
use pocketmine\level\generator\populator\Populator;
use pocketmine\math\Vector3;
use pocketmine\utils\Random;
use function abs;
use function max;
use function min;

/**
 * Enhanced cross-edition Nether world generator (0.14.0 - 1.26.66+ & Java):
 * - Four BetterNether-inspired sub-biomes: Nether Wastes, Soul Sand Valley,
 *   Fungal Mushroom Grove, and Quartz Spire Rift
 * - Jagged bedrock roof/floor, gravel/soul-sand lava shores, obsidian pillars,
 *   multi-branch ceiling glowstone clusters, Nether quartz veins, giant mushrooms,
 *   lava cascades, and deterministic Fortresses / Ancient Spires / Ruined Portals
 */
class Nether extends Generator{

	private const ZONE_WASTES = 0;
	private const ZONE_SOUL_VALLEY = 1;
	private const ZONE_FUNGAL_GROVE = 2;
	private const ZONE_QUARTZ_RIFT = 3;

	/** @var Populator[] */
	private $populators = [];
	private $waterHeight = 31;
	private $emptyHeight = 64;
	private $emptyAmplitude = 1;
	private $density = 0.52;

	/** @var Populator[] */
	private $generationPopulators = [];
	private $noiseBase;
	private $noiseBiome;
	private $noiseDetail;
	private $noisePillar;

	public function __construct(array $options = []){

	}

	public function getName() : string{
		return "nether";
	}

	public function getSettings() : array{
		return [];
	}

	public function init(ChunkManager $level, Random $random) : void{
		parent::init($level, $random);
		$seed = $this->level->getSeed();
		$this->random->setSeed($seed);
		$this->noiseBase = new Simplex(new Random($seed ^ 0x4E3743F1), 4, 1 / 4, 1 / 64);
		$this->noiseBiome = new Simplex(new Random($seed ^ 0xB10E4E71), 3, 0.5, 1 / 240);
		$this->noiseDetail = new Simplex(new Random($seed ^ 0xD37A1199), 2, 0.5, 1 / 48);
		$this->noisePillar = new Simplex(new Random($seed ^ 0x911AA402), 2, 0.5, 1 / 26);

		$ores = new Ore();
		$ores->setOreTypes([
			new OreType(Block::get(Block::NETHER_QUARTZ_ORE), 14, 10, 12, 114, Block::NETHERRACK),
			new OreType(Block::get(Block::SOUL_SAND), 4, 24, 24, 64, Block::NETHERRACK),
			new OreType(Block::get(Block::GRAVEL), 3, 28, 28, 42, Block::NETHERRACK),
		]);
		$this->populators[] = $ores;
		$this->populators[] = new NetherStructurePopulator();
	}

	private function sampleZone(int $wx, int $wz) : int{
		$temp = $this->noiseBiome->noise2D($wx, $wz, true);
		$hum = $this->noiseDetail->noise2D($wx + 317, $wz - 521, true);
		if($temp < -0.26){
			return self::ZONE_SOUL_VALLEY;
		}
		if($temp > 0.25 && $hum > -0.1){
			return self::ZONE_FUNGAL_GROVE;
		}
		if($hum < -0.35){
			return self::ZONE_QUARTZ_RIFT;
		}
		return self::ZONE_WASTES;
	}

	public function generateChunk(int $chunkX, int $chunkZ) : void{
		$seed = $this->level->getSeed();
		$this->random->setSeed(0xdeadbeef ^ ($chunkX << 8) ^ $chunkZ ^ $seed);

		$noise = $this->noiseBase->getFastNoise3D(16, 128, 16, 4, 8, 4, $chunkX * 16, 0, $chunkZ * 16);
		$chunk = $this->level->getChunk($chunkX, $chunkZ);
		$baseX = $chunkX << 4;
		$baseZ = $chunkZ << 4;

		for($x = 0; $x < 16; ++$x){
			$wx = $baseX + $x;
			for($z = 0; $z < 16; ++$z){
				$wz = $baseZ + $z;
				$biome = Biome::getBiome(Biome::HELL);
				$chunk->setBiomeId($x, $z, $biome->getId());

				$zone = $this->sampleZone($wx, $wz);
				$detail = $this->noiseDetail->noise2D($wx, $wz, true);
				$pillar = $this->noisePillar->noise2D($wx, $wz, true);

				$floorBedrock = 1 + (int) (($detail + 1.0) * 1.1);
				$roofBedrock = 125 - (int) ((abs($detail)) * 1.5);
				$densityShift = $zone === self::ZONE_QUARTZ_RIFT ? -0.08 : ($zone === self::ZONE_SOUL_VALLEY ? -0.04 : 0.0);

				// Rare dramatic obsidian/basalt pillars rising in Wastes & Soul Valleys
				$isPillar = ($zone === self::ZONE_WASTES || $zone === self::ZONE_SOUL_VALLEY) && $pillar > 0.72;

				for($y = 0; $y < 128; ++$y){
					if($y <= $floorBedrock || $y >= $roofBedrock){
						$chunk->setBlockId($x, $y, $z, Block::BEDROCK);
						continue;
					}
					if($isPillar && $y >= 26 && $y <= 88){
						$chunk->setBlockId($x, $y, $z, ($y % 5 === 0) ? Block::NETHERRACK : Block::OBSIDIAN);
						continue;
					}

					$noiseValue = (abs($this->emptyHeight - $y) / $this->emptyHeight) * $this->emptyAmplitude - $noise[$x][$z][$y];
					$noiseValue -= 1 - ($this->density + $densityShift);

					if($noiseValue > 0){
						$chunk->setBlockId($x, $y, $z, Block::NETHERRACK);
					}elseif($y <= $this->waterHeight){
						$chunk->setBlockId($x, $y, $z, Block::STILL_LAVA);
					}
				}

				// Biome surface cover (Soul Sand shelves, Gravel beaches, Fungal Grove moss/soul pockets)
				for($y = 30; $y < 110; ++$y){
					$id = $chunk->getBlockId($x, $y, $z);
					$above = $chunk->getBlockId($x, $y + 1, $z);
					if($id !== Block::NETHERRACK || $above !== Block::AIR){
						continue;
					}
					if($zone === self::ZONE_SOUL_VALLEY){
						if($y <= 78){
							$chunk->setBlockId($x, $y, $z, Block::SOUL_SAND);
							if($y > 33 && $chunk->getBlockId($x, $y - 1, $z) === Block::NETHERRACK){
								$chunk->setBlockId($x, $y - 1, $z, Block::SOUL_SAND);
							}
						}
					}elseif($zone === self::ZONE_FUNGAL_GROVE){
						if($y >= 32 && $y <= 86 && ($detail > -0.15)){
							$chunk->setBlockId($x, $y, $z, Block::SOUL_SAND);
						}
					}elseif($y >= 31 && $y <= 34){
						if($detail > 0.25){
							$chunk->setBlockId($x, $y, $z, Block::GRAVEL);
						}elseif($detail < -0.25){
							$chunk->setBlockId($x, $y, $z, Block::SOUL_SAND);
						}
					}
				}
			}
		}

		foreach($this->generationPopulators as $populator){
			$populator->populate($this->level, $chunkX, $chunkZ, $this->random);
		}
	}

	public function populateChunk(int $chunkX, int $chunkZ) : void{
		$seed = $this->level->getSeed();
		$this->random->setSeed(0xdeadbeef ^ ($chunkX << 8) ^ $chunkZ ^ $seed);

		foreach($this->populators as $populator){
			$populator->populate($this->level, $chunkX, $chunkZ, $this->random);
		}

		$this->populateNetherDetails($chunkX, $chunkZ, $seed);

		$chunk = $this->level->getChunk($chunkX, $chunkZ);
		$biome = Biome::getBiome($chunk->getBiomeId(7, 7));
		$biome->populateChunk($this->level, $chunkX, $chunkZ, $this->random);
	}

	private function populateNetherDetails(int $chunkX, int $chunkZ, int $seed) : void{
		$out = new ClippedChunkManager($this->level, $chunkX, $chunkZ);
		$baseX = $chunkX << 4;
		$baseZ = $chunkZ << 4;

		// 1. Multi-chunk Giant Nether Mushrooms & Fossil Rib Arches evaluated cleanly over 3x3 neighborhood
		for($nx = $chunkX - 1; $nx <= $chunkX + 1; ++$nx){
			for($nz = $chunkZ - 1; $nz <= $chunkZ + 1; ++$nz){
				$nChunk = $this->level->getChunk($nx, $nz);
				if($nChunk === null){
					continue;
				}
				$nBaseX = $nx << 4;
				$nBaseZ = $nz << 4;
				$zone = $this->sampleZone($nBaseX + 8, $nBaseZ + 8);
				$nr = new Random((($nx * 374761393) ^ ($nz * 668265263) ^ $seed ^ 0xBE77E4) & 0x7fffffff);

				if($zone === self::ZONE_FUNGAL_GROVE){
					$mushrooms = 1 + $nr->nextBoundedInt(2);
					for($m = 0; $m < $mushrooms; ++$m){
						$wx = $nBaseX + 3 + $nr->nextBoundedInt(10);
						$wz = $nBaseZ + 3 + $nr->nextBoundedInt(10);
						$surfY = $this->findGroundSurface($wx, $wz, 34, 92);
						if($surfY > 0){
							$this->placeGiantNetherMushroom($out, $wx, $surfY + 1, $wz, $nr->nextBoolean(), 4 + $nr->nextBoundedInt(4));
						}
					}
				}elseif($zone === self::ZONE_SOUL_VALLEY && $nr->nextBoundedInt(4) === 0){
					$wx = $nBaseX + 4 + $nr->nextBoundedInt(8);
					$wz = $nBaseZ + 4 + $nr->nextBoundedInt(8);
					$surfY = $this->findGroundSurface($wx, $wz, 34, 78);
					if($surfY > 0){
						$this->placeSoulFossilRib($out, $wx, $surfY + 1, $wz, $nr->nextBoolean());
					}
				}
			}
		}

		// 2. Per-chunk Glowstone Ceiling Clusters, Mushrooms, Wart, Fire, Quartz Spires, and Lava Falls
		for($i = 0; $i < 6; ++$i){
			$wx = $baseX + $this->random->nextBoundedInt(16);
			$wz = $baseZ + $this->random->nextBoundedInt(16);
			$wy = 48 + $this->random->nextBoundedInt(68);
			if($this->level->getBlockIdAt($wx, $wy, $wz) === Block::NETHERRACK && $this->level->getBlockIdAt($wx, $wy - 1, $wz) === Block::AIR){
				$this->placeGlowstoneCluster($out, $wx, $wy - 1, $wz, $this->random);
			}
		}

		for($lx = 0; $lx < 16; ++$lx){
			for($lz = 0; $lz < 16; ++$lz){
				$wx = $baseX + $lx;
				$wz = $baseZ + $lz;
				$zone = $this->sampleZone($wx, $wz);

				if($zone === self::ZONE_QUARTZ_RIFT && $this->random->nextBoundedInt(42) === 0){
					$surfY = $this->findGroundSurface($wx, $wz, 33, 95);
					if($surfY > 0){
						$h = 2 + $this->random->nextBoundedInt(4);
						for($dy = 1; $dy <= $h && ($surfY + $dy) < 118; ++$dy){
							if($this->level->getBlockIdAt($wx, $surfY + $dy, $wz) === Block::AIR){
								$out->setBlockIdAt($wx, $surfY + $dy, $wz, ($dy === $h) ? Block::GLOWSTONE : Block::NETHER_QUARTZ_ORE);
							}
						}
					}
				}

				if($this->random->nextBoundedInt($zone === self::ZONE_FUNGAL_GROVE ? 6 : 28) === 0){
					$surfY = $this->findGroundSurface($wx, $wz, 32, 95);
					if($surfY > 0){
						$ground = $this->level->getBlockIdAt($wx, $surfY, $wz);
						if($zone === self::ZONE_FUNGAL_GROVE && $ground === Block::SOUL_SAND && $this->random->nextBoundedInt(4) === 0){
							$out->setBlockIdAt($wx, $surfY + 1, $wz, Block::NETHER_WART_PLANT);
							$out->setBlockDataAt($wx, $surfY + 1, $wz, $this->random->nextBoundedInt(3));
						}elseif($ground === Block::NETHERRACK || $ground === Block::SOUL_SAND){
							$out->setBlockIdAt($wx, $surfY + 1, $wz, $this->random->nextBoolean() ? Block::RED_MUSHROOM : Block::BROWN_MUSHROOM);
						}
					}
				}

				if($this->random->nextBoundedInt($zone === self::ZONE_SOUL_VALLEY ? 26 : 44) === 0){
					$surfY = $this->findGroundSurface($wx, $wz, 33, 98);
					if($surfY > 0){
						$ground = $this->level->getBlockIdAt($wx, $surfY, $wz);
						if($ground === Block::NETHERRACK || $ground === Block::SOUL_SAND){
							$out->setBlockIdAt($wx, $surfY + 1, $wz, Block::FIRE);
						}
					}
				}
			}
		}

		// Occasional ceiling lava pocket spring
		if($this->random->nextBoundedInt(5) === 0){
			$wx = $baseX + 2 + $this->random->nextBoundedInt(12);
			$wz = $baseZ + 2 + $this->random->nextBoundedInt(12);
			$wy = 62 + $this->random->nextBoundedInt(46);
			if(
				$this->level->getBlockIdAt($wx, $wy, $wz) === Block::NETHERRACK &&
				$this->level->getBlockIdAt($wx, $wy - 1, $wz) === Block::AIR &&
				$this->level->getBlockIdAt($wx + 1, $wy, $wz) === Block::NETHERRACK &&
				$this->level->getBlockIdAt($wx - 1, $wy, $wz) === Block::NETHERRACK &&
				$this->level->getBlockIdAt($wx, $wy, $wz + 1) === Block::NETHERRACK &&
				$this->level->getBlockIdAt($wx, $wy, $wz - 1) === Block::NETHERRACK
			){
				$out->setBlockIdAt($wx, $wy, $wz, Block::FLOWING_LAVA);
			}
		}
	}

	private function findGroundSurface(int $wx, int $wz, int $minY, int $maxY) : int{
		for($y = $maxY; $y >= $minY; --$y){
			$id = $this->level->getBlockIdAt($wx, $y, $wz);
			if(($id === Block::NETHERRACK || $id === Block::SOUL_SAND || $id === Block::GRAVEL) &&
				$this->level->getBlockIdAt($wx, $y + 1, $wz) === Block::AIR &&
				$this->level->getBlockIdAt($wx, $y + 2, $wz) === Block::AIR
			){
				return $y;
			}
		}
		return -1;
	}

	private function placeGlowstoneCluster(ClippedChunkManager $out, int $wx, int $wy, int $wz, Random $rand) : void{
		$out->setBlockIdAt($wx, $wy, $wz, Block::GLOWSTONE);
		$branches = 10 + $rand->nextBoundedInt(10);
		for($i = 0; $i < $branches; ++$i){
			$x = $wx + $rand->nextRange(-2, 2);
			$y = $wy - $rand->nextBoundedInt(5);
			$z = $wz + $rand->nextRange(-2, 2);
			if($y <= 34 || $y >= 122 || !$out->contains($x, $z)){
				continue;
			}
			if($out->getBlockIdAt($x, $y, $z) !== Block::AIR){
				continue;
			}
			$adj = 0;
			foreach([[$x + 1, $y, $z], [$x - 1, $y, $z], [$x, $y + 1, $z], [$x, $y - 1, $z], [$x, $y, $z + 1], [$x, $y, $z - 1]] as [$ax, $ay, $az]){
				if($this->level->getBlockIdAt($ax, $ay, $az) === Block::GLOWSTONE){
					++$adj;
				}
			}
			if($adj >= 1 && $adj <= 3){
				$out->setBlockIdAt($x, $y, $z, Block::GLOWSTONE);
			}
		}
	}

	private function placeGiantNetherMushroom(ClippedChunkManager $out, int $cx, int $baseY, int $cz, bool $red, int $height) : void{
		if($baseY + $height + 2 >= 122){
			return;
		}
		$capBlock = $red ? Block::RED_MUSHROOM_BLOCK : Block::BROWN_MUSHROOM_BLOCK;
		// Stem (mushroom stalk meta 10)
		for($dy = 0; $dy < $height; ++$dy){
			if($out->contains($cx, $cz) && $out->getBlockIdAt($cx, $baseY + $dy, $cz) === Block::AIR){
				$out->setBlockIdAt($cx, $baseY + $dy, $cz, Block::BROWN_MUSHROOM_BLOCK);
				$out->setBlockDataAt($cx, $baseY + $dy, $cz, 10);
			}
		}
		$topY = $baseY + $height;
		if($red){
			for($dx = -2; $dx <= 2; ++$dx){
				for($dz = -2; $dz <= 2; ++$dz){
					if(abs($dx) === 2 && abs($dz) === 2){
						continue;
					}
					for($dy = -1; $dy <= 0; ++$dy){
						$y = $topY + $dy;
						$isOuter = abs($dx) === 2 || abs($dz) === 2 || $dy === 0;
						if($dy === 0 && (abs($dx) === 2 || abs($dz) === 2)){
							continue;
						}
						if($isOuter && $out->contains($cx + $dx, $cz + $dz) && $out->getBlockIdAt($cx + $dx, $y, $cz + $dz) === Block::AIR){
							$out->setBlockIdAt($cx + $dx, $y, $cz + $dz, $capBlock);
							$out->setBlockDataAt($cx + $dx, $y, $cz + $dz, 14);
						}
					}
				}
			}
			// Hanging BetterNether glowstone bulb under canopy
			if($out->contains($cx + 1, $cz) && $out->getBlockIdAt($cx + 1, $topY - 2, $cz) === Block::AIR){
				$out->setBlockIdAt($cx + 1, $topY - 2, $cz, Block::GLOWSTONE);
			}
		}else{
			for($dx = -2; $dx <= 2; ++$dx){
				for($dz = -2; $dz <= 2; ++$dz){
					if(abs($dx) === 2 && abs($dz) === 2){
						continue;
					}
					if($out->contains($cx + $dx, $cz + $dz) && $out->getBlockIdAt($cx + $dx, $topY, $cz + $dz) === Block::AIR){
						$out->setBlockIdAt($cx + $dx, $topY, $cz + $dz, $capBlock);
						$out->setBlockDataAt($cx + $dx, $topY, $cz + $dz, 14);
					}
				}
			}
		}
	}

	private function placeSoulFossilRib(ClippedChunkManager $out, int $cx, int $baseY, int $cz, bool $alongX) : void{
		if($baseY + 6 >= 118){
			return;
		}
		for($step = -3; $step <= 3; $step += 3){
			for($k = 0; $k < 5; ++$k){
				$dx = $alongX ? $step : $k - 2;
				$dz = $alongX ? $k - 2 : $step;
				$archY = $baseY + ($k === 0 || $k === 4 ? 1 : ($k === 2 ? 4 : 3));
				if($out->contains($cx + $dx, $cz + $dz) && $out->getBlockIdAt($cx + $dx, $archY, $cz + $dz) === Block::AIR){
					$out->setBlockIdAt($cx + $dx, $archY, $cz + $dz, Block::QUARTZ_BLOCK);
				}
			}
		}
	}

	public function getSpawn() : Vector3{
		// Locate safe cavern ground inside Nether instead of above bedrock Y=128
		for($radius = 0; $radius <= 16; $radius += 4){
			for($dx = -$radius; $dx <= $radius; $dx += 4){
				for($dz = -$radius; $dz <= $radius; $dz += 4){
					$wx = 127 + $dx;
					$wz = 127 + $dz;
					for($y = 85; $y >= 34; --$y){
						$id = $this->level->getBlockIdAt($wx, $y, $wz);
						if(
							($id === Block::NETHERRACK || $id === Block::SOUL_SAND || $id === Block::NETHER_BRICK_BLOCK || $id === Block::GRAVEL) &&
							$this->level->getBlockIdAt($wx, $y + 1, $wz) === Block::AIR &&
							$this->level->getBlockIdAt($wx, $y + 2, $wz) === Block::AIR
						){
							return new Vector3($wx + 0.5, $y + 1, $wz + 0.5);
						}
					}
				}
			}
		}
		return new Vector3(127.5, 64.0, 127.5);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
