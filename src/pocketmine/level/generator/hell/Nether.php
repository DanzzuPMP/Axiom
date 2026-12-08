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
use pocketmine\level\generator\InvalidGeneratorOptionsException;
use pocketmine\level\generator\noise\Simplex;
use pocketmine\level\generator\populator\ClippedChunkManager;
use pocketmine\level\generator\populator\NetherStructurePopulator;
use pocketmine\level\generator\populator\Populator;
use pocketmine\math\Vector3;
use pocketmine\utils\Random;
use function abs;
use function floor;
use function max;
use function min;

class Nether extends Generator{

	private const LAVA_SEA_LEVEL = 32;
	private const ZONE_WASTES = 0;
	private const ZONE_SOUL_VALLEY = 1;
	private const ZONE_WART_FOREST = 2;

	/** @var Populator[] */
	private array $populators = [];
	/** @var array<string, mixed> */
	private array $options = [];

	private Simplex $cavernNoise;
	private Simplex $detailNoise;
	private Simplex $biomeNoise;
	private Simplex $shoreNoise;

	/**
	 * @throws InvalidGeneratorOptionsException
	 */
	public function __construct(array $options = []){
		$this->options = $options;
	}

	public function getName() : string{
		return "nether";
	}

	public function getWaterHeight() : int{
		return self::LAVA_SEA_LEVEL;
	}

	public function getSettings() : array{
		return $this->options;
	}

	public function init(ChunkManager $level, Random $random) : void{
		parent::init($level, $random);

		$seed = $random->getSeed();
		$this->cavernNoise = new Simplex($random, 3, 0.5, 1 / 48);
		$this->detailNoise = new Simplex(new Random($seed ^ 0x4E455448), 2, 0.5, 1 / 20);
		$this->biomeNoise = new Simplex(new Random($seed ^ 0x56414C4C), 2, 0.5, 1 / 220);
		$this->shoreNoise = new Simplex(new Random($seed ^ 0x53484F52), 2, 0.5, 1 / 26);

		$this->populators[] = new NetherStructurePopulator();
	}

	private function sampleZone(int $wx, int $wz) : int{
		$v = $this->biomeNoise->getNoise2D((float) $wx, (float) $wz);
		if($v < -0.26){
			return self::ZONE_SOUL_VALLEY;
		}
		if($v > 0.34){
			return self::ZONE_WART_FOREST;
		}
		return self::ZONE_WASTES;
	}

	public function generateChunk(int $chunkX, int $chunkZ) : void{
		$this->random->setSeed(0xdeadbeef ^ ($chunkX << 8) ^ $chunkZ ^ $this->level->getSeed());

		$chunk = $this->level->getChunk($chunkX, $chunkZ);
		if($chunk === null){
			return;
		}

		$baseX = $chunkX << 4;
		$baseZ = $chunkZ << 4;

		// Coarse 4x4x4 trilinear density grid (5 x 33 x 5) matching vanilla Nether 1.18+ / 1.21 cavern shaping
		$grid = [];
		for($gx = 0; $gx <= 4; ++$gx){
			$wx = (float) ($baseX + ($gx << 2));
			for($gz = 0; $gz <= 4; ++$gz){
				$wz = (float) ($baseZ + ($gz << 2));
				for($gy = 0; $gy <= 32; ++$gy){
					$wy = $gy << 2;

					$d = $this->cavernNoise->getNoise3D($wx, (float) ($wy * 1.45), $wz)
						+ (0.28 * $this->detailNoise->getNoise3D($wx, (float) ($wy * 1.2), $wz));

					// Upper & lower world bounds clamped solid like vanilla nether.json
					if($wy <= 24){
						$floorT = (24 - $wy) / 24.0;
						$d += $floorT * $floorT * 1.65;
					}
					if($wy >= 100){
						$ceilT = ($wy - 100) / 28.0;
						$d += $ceilT * $ceilT * 1.85;
					}
					// Slightly bias around lava sea (31..46) to carve wide open Nether oceans & shores
					if($wy >= 28 && $wy <= 54){
						$d -= 0.14;
					}

					$grid[$gx][$gz][$gy] = $d;
				}
			}
		}

		for($x = 0; $x < 16; ++$x){
			$wx = $baseX + $x;
			$gx = $x >> 2;
			$fx = ($x & 3) * 0.25;

			for($z = 0; $z < 16; ++$z){
				$wz = $baseZ + $z;
				$chunk->setBiomeId($x, $z, Biome::HELL);
				$gz = $z >> 2;
				$fz = ($z & 3) * 0.25;

				$zone = $this->sampleZone($wx, $wz);
				$shore = $this->shoreNoise->getNoise2D((float) $wx, (float) $wz);

				// Bedrock floor (y=0..4) & ceiling (y=123..127)
				$chunk->setBlockId($x, 0, $z, Block::BEDROCK);
				$chunk->setBlockId($x, 127, $z, Block::BEDROCK);

				$prevSolid = true;
				for($y = 1; $y < 127; ++$y){
					if($y <= 4 && $this->random->nextBoundedInt(5) >= $y){
						$chunk->setBlockId($x, $y, $z, Block::BEDROCK);
						$prevSolid = true;
						continue;
					}
					if($y >= 123 && $this->random->nextBoundedInt(5) >= (127 - $y)){
						$chunk->setBlockId($x, $y, $z, Block::BEDROCK);
						$prevSolid = true;
						continue;
					}

					$gy = $y >> 2;
					$fy = ($y & 3) * 0.25;

					$c00 = $grid[$gx][$gz][$gy] * (1.0 - $fy) + $grid[$gx][$gz][$gy + 1] * $fy;
					$c10 = $grid[$gx + 1][$gz][$gy] * (1.0 - $fy) + $grid[$gx + 1][$gz][$gy + 1] * $fy;
					$c01 = $grid[$gx][$gz + 1][$gy] * (1.0 - $fy) + $grid[$gx][$gz + 1][$gy + 1] * $fy;
					$c11 = $grid[$gx + 1][$gz + 1][$gy] * (1.0 - $fy) + $grid[$gx + 1][$gz + 1][$gy + 1] * $fy;

					$c0 = $c00 * (1.0 - $fx) + $c10 * $fx;
					$c1 = $c01 * (1.0 - $fx) + $c11 * $fx;
					$density = $c0 * (1.0 - $fz) + $c1 * $fz;

					if($density > 0.06){
						$blockId = Block::NETHERRACK;
						if($zone === self::ZONE_WASTES){
							if($y >= 29 && $y <= 34){
								if($shore > 0.28){
									$blockId = Block::GRAVEL;
								}elseif($shore < -0.32){
									$blockId = Block::SOUL_SAND;
								}elseif($y <= 31 && $shore > 0.05 && $this->random->nextBoundedInt(7) === 0){
									$blockId = Block::MAGMA;
								}
							}
						}elseif($zone === self::ZONE_SOUL_VALLEY){
							if($y >= 28 && $y <= 33 && $shore > 0.2){
								$blockId = Block::SOUL_SAND;
							}
						}
						$chunk->setBlockId($x, $y, $z, $blockId);
						$prevSolid = true;
					}else{
						if($y < self::LAVA_SEA_LEVEL){
							$chunk->setBlockId($x, $y, $z, Block::STILL_LAVA);
						}elseif($prevSolid && $y >= self::LAVA_SEA_LEVEL && $y <= 92){
							// Surface pass on newly exposed cavern floor (just below $y)
							if($zone === self::ZONE_SOUL_VALLEY){
								$chunk->setBlockId($x, $y - 1, $z, Block::SOUL_SAND);
								if($y > 3){
									$chunk->setBlockId($x, $y - 2, $z, Block::SOUL_SAND);
								}
							}elseif($zone === self::ZONE_WART_FOREST && $y >= 33){
								$chunk->setBlockId($x, $y - 1, $z, ($shore > -0.15) ? Block::NETHER_WART_BLOCK : Block::NETHERRACK);
							}
						}
						$prevSolid = false;
					}
				}
			}
		}
	}

	public function populateChunk(int $chunkX, int $chunkZ) : void{
		$this->random->setSeed(0xdeadbeef ^ ($chunkX << 8) ^ $chunkZ ^ $this->level->getSeed());
		$this->populateNetherDetails($chunkX, $chunkZ);

		foreach($this->populators as $populator){
			$populator->populate($this->level, $chunkX, $chunkZ, $this->random);
		}
	}

	private function populateNetherDetails(int $chunkX, int $chunkZ) : void{
		$out = new ClippedChunkManager($this->level, $chunkX, $chunkZ);
		$baseX = $chunkX << 4;
		$baseZ = $chunkZ << 4;

		// 1. Vanilla Nether Quartz Ore pockets
		for($i = 0; $i < 16; ++$i){
			$wx = $baseX + $this->random->nextBoundedInt(16);
			$wy = 10 + $this->random->nextBoundedInt(108);
			$wz = $baseZ + $this->random->nextBoundedInt(16);
			for($j = 0; $j < 6; ++$j){
				$ox = $wx + $this->random->nextBoundedInt(3) - 1;
				$oy = max(6, min(121, $wy + $this->random->nextBoundedInt(3) - 1));
				$oz = $wz + $this->random->nextBoundedInt(3) - 1;
				if($out->contains($ox, $oz) && $out->getBlockIdAt($ox, $oy, $oz) === Block::NETHERRACK){
					$out->setBlockIdAt($ox, $oy, $oz, Block::NETHER_QUARTZ_ORE);
				}
			}
		}

		// 2. Vanilla Glowstone hanging clusters under Netherrack ceilings
		for($i = 0; $i < 9; ++$i){
			$wx = $baseX + $this->random->nextBoundedInt(16);
			$wz = $baseZ + $this->random->nextBoundedInt(16);
			$startY = 48 + $this->random->nextBoundedInt(70);
			for($y = $startY; $y <= 121; ++$y){
				if($out->getBlockIdAt($wx, $y, $wz) === Block::AIR && $out->getBlockIdAt($wx, $y + 1, $wz) === Block::NETHERRACK){
					$this->placeGlowstoneCluster($out, $wx, $y, $wz);
					break;
				}
			}
		}

		// 3. Natural Soul Sand Valley rock stalagmite columns (stonebrick/netherrack - NO obsidian/glowstone stripes)
		for($i = 0; $i < 2; ++$i){
			$wx = $baseX + 2 + $this->random->nextBoundedInt(12);
			$wz = $baseZ + 2 + $this->random->nextBoundedInt(12);
			if($this->sampleZone($wx, $wz) !== self::ZONE_SOUL_VALLEY){
				continue;
			}
			$floorY = $this->findGroundSurface($out, $wx, $wz, 33, 66);
			if($floorY > 0 && $out->getBlockIdAt($wx, $floorY, $wz) === Block::SOUL_SAND){
				$h = 5 + $this->random->nextBoundedInt(9);
				for($dy = 1; $dy <= $h; ++$dy){
					if($floorY + $dy >= 118 || $out->getBlockIdAt($wx, $floorY + $dy, $wz) !== Block::AIR){
						break;
					}
					$out->setBlockIdAt($wx, $floorY + $dy, $wz, ($dy % 3 === 0) ? Block::STONEBRICK : Block::COBBLESTONE);
					$out->setBlockDataAt($wx, $floorY + $dy, $wz, ($dy % 3 === 0) ? 2 : 0);
				}
			}
		}

		// 4. Crimson / Wart Forest giant fungi & Nether Wastes surface fire/mushrooms
		for($i = 0; $i < 4; ++$i){
			$wx = $baseX + 2 + $this->random->nextBoundedInt(12);
			$wz = $baseZ + 2 + $this->random->nextBoundedInt(12);
			$zone = $this->sampleZone($wx, $wz);
			$ground = $this->findGroundSurface($out, $wx, $wz, 33, 94);
			if($ground <= 0){
				continue;
			}
			$belowId = $out->getBlockIdAt($wx, $ground, $wz);
			if($zone === self::ZONE_WART_FOREST && $belowId === Block::NETHER_WART_BLOCK){
				$this->placeCrimsonFungusTree($out, $wx, $ground, $wz, 4 + $this->random->nextBoundedInt(4));
			}elseif($belowId === Block::NETHERRACK){
				$r = $this->random->nextBoundedInt(18);
				if($r < 2){
					$out->setBlockIdAt($wx, $ground + 1, $wz, Block::FIRE);
				}elseif($r === 2){
					$out->setBlockIdAt($wx, $ground + 1, $wz, Block::BROWN_MUSHROOM);
				}elseif($r === 3){
					$out->setBlockIdAt($wx, $ground + 1, $wz, Block::RED_MUSHROOM);
				}
			}
		}
	}

	private function findGroundSurface(ChunkManager $lvl, int $wx, int $wz, int $minY, int $maxY) : int{
		for($y = $minY; $y <= $maxY; ++$y){
			$id = $lvl->getBlockIdAt($wx, $y, $wz);
			if($id !== Block::AIR && $id !== Block::STILL_LAVA && $id !== Block::LAVA){
				if($lvl->getBlockIdAt($wx, $y + 1, $wz) === Block::AIR && $lvl->getBlockIdAt($wx, $y + 2, $wz) === Block::AIR){
					return $y;
				}
			}
		}
		return -1;
	}

	private function placeGlowstoneCluster(ClippedChunkManager $out, int $wx, int $wy, int $wz) : void{
		$out->setBlockIdAt($wx, $wy, $wz, Block::GLOWSTONE);
		for($i = 0; $i < 16; ++$i){
			$tx = $wx + $this->random->nextBoundedInt(5) - 2;
			$ty = $wy - $this->random->nextBoundedInt(4);
			$tz = $wz + $this->random->nextBoundedInt(5) - 2;
			if($ty <= self::LAVA_SEA_LEVEL || !$out->contains($tx, $tz) || $out->getBlockIdAt($tx, $ty, $tz) !== Block::AIR){
				continue;
			}
			$adj = 0;
			foreach([[1, 0, 0], [-1, 0, 0], [0, 1, 0], [0, -1, 0], [0, 0, 1], [0, 0, -1]] as [$dx, $dy, $dz]){
				if($out->getBlockIdAt($tx + $dx, $ty + $dy, $tz + $dz) === Block::GLOWSTONE){
					++$adj;
				}
			}
			if($adj >= 1){
				$out->setBlockIdAt($tx, $ty, $tz, Block::GLOWSTONE);
			}
		}
	}

	private function placeCrimsonFungusTree(ClippedChunkManager $out, int $cx, int $baseY, int $cz, int $height) : void{
		for($dy = 1; $dy <= $height; ++$dy){
			if($baseY + $dy >= 120){
				return;
			}
			if($out->contains($cx, $cz)){
				$out->setBlockIdAt($cx, $baseY + $dy, $cz, Block::RED_NETHER_BRICK);
			}
		}
		$topY = $baseY + $height;
		for($dy = -2; $dy <= 1; ++$dy){
			$r = ($dy === 1) ? 1 : 2;
			for($dx = -$r; $dx <= $r; ++$dx){
				for($dz = -$r; $dz <= $r; ++$dz){
					if($dy < 1 && abs($dx) === $r && abs($dz) === $r && $this->random->nextBoolean()){
						continue;
					}
					$wx = $cx + $dx;
					$wy = $topY + $dy;
					$wz = $cz + $dz;
					if($wy >= 123 || !$out->contains($wx, $wz)){
						continue;
					}
					if($out->getBlockIdAt($wx, $wy, $wz) === Block::AIR){
						$isShroomlight = ($dy === -1 && ((abs($dx) === 1 && $dz === 0) || ($dx === 0 && abs($dz) === 1)) && $this->random->nextBoundedInt(4) === 0);
						$out->setBlockIdAt($wx, $wy, $wz, $isShroomlight ? Block::GLOWSTONE : Block::NETHER_WART_BLOCK);
					}
				}
			}
		}
	}

	public function getSpawn() : Vector3{
		for($r = 0; $r <= 32; $r += 2){
			for($dx = -$r; $dx <= $r; $dx += 2){
				for($dz = -$r; $dz <= $r; $dz += 2){
					for($y = 35; $y <= 92; ++$y){
						$below = $this->level->getBlockIdAt($dx, $y - 1, $dz);
						if($below === Block::NETHERRACK || $below === Block::SOUL_SAND || $below === Block::NETHER_WART_BLOCK){
							if($this->level->getBlockIdAt($dx, $y, $dz) === Block::AIR && $this->level->getBlockIdAt($dx, $y + 1, $dz) === Block::AIR){
								return new Vector3((float) $dx + 0.5, (float) $y, (float) $dz + 0.5);
							}
						}
					}
				}
			}
		}
		return new Vector3(0.5, 64.0, 0.5);
	}
}
