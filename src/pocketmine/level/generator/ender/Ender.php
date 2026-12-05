<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\level\generator\ender;

use pocketmine\block\Block;
use pocketmine\block\BlockIds;
use pocketmine\level\biome\Biome;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\Generator;
use pocketmine\level\generator\noise\Simplex;
use pocketmine\level\generator\populator\EnderStructurePopulator;
use pocketmine\level\generator\populator\Populator;
use pocketmine\math\Vector3;
use pocketmine\utils\Random;
use function max;
use function min;
use function sqrt;

/**
 * BetterEnd & Vanilla-inspired End Dimension Generator:
 * - Sculpted terraced Main End Island (radius ~94) with void moat (94..220)
 * - Deterministic Outer End Floating Islands (including showcase End City anchor around X=1024, Z=0)
 * - Clean cylindrical Obsidian Pillar ring, Exit Portal shrine, Main/Return End Gateways,
 *   Purpur/EndBrick End Cities & End Ships, and branching Chorus Fruit groves (NO Ender Dragon)
 */
class Ender extends Generator{

	/** @var Populator[] */
	private $populators = [];
	private $waterHeight = 0;

	/** @var Populator[] */
	private $generationPopulators = [];
	private $noiseBase;
	private $noiseOuter;
	private $noiseSurface;

	public function __construct(array $options = []){

	}

	public function getName() : string{
		return "ender";
	}

	public function getWaterHeight() : int{
		return $this->waterHeight;
	}

	public function getSettings() : array{
		return [];
	}

	public function init(ChunkManager $level, Random $random) : void{
		parent::init($level, $random);
		$seed = $this->level->getSeed();
		$this->random->setSeed($seed);
		$this->noiseBase = new Simplex(new Random($seed ^ 0xE1D001), 4, 1 / 4, 1 / 56);
		$this->noiseOuter = new Simplex(new Random($seed ^ 0xE1D002), 3, 0.5, 1 / 128);
		$this->noiseSurface = new Simplex(new Random($seed ^ 0xE1D003), 3, 0.5, 1 / 36);
		$this->populators[] = new EnderStructurePopulator();
	}

	public function generateChunk(int $chunkX, int $chunkZ) : void{
		$seed = $this->level->getSeed();
		$this->random->setSeed(0xa6fe78dc ^ ($chunkX << 8) ^ $chunkZ ^ $seed);

		$noise = $this->noiseBase->getFastNoise3D(16, 128, 16, 4, 8, 4, $chunkX * 16, 0, $chunkZ * 16);
		$chunk = $this->level->getChunk($chunkX, $chunkZ);
		$baseX = $chunkX << 4;
		$baseZ = $chunkZ << 4;

		for($x = 0; $x < 16; ++$x){
			$wx = $baseX + $x;
			for($z = 0; $z < 16; ++$z){
				$wz = $baseZ + $z;
				$chunk->setBiomeId($x, $z, Biome::END);

				$horizDist = sqrt(($wx * $wx) + ($wz * $wz));
				$isMainIsland = $horizDist < 94.0;

				// Showcase Outer End hub island at (1024, 0) + (1048, 16) for End Gateway & End City
				$hubDist = sqrt((($wx - 1036) * ($wx - 1036)) + (($wz - 8) * ($wz - 8)));
				$isHubIsland = $hubDist < 42.0;

				$isOuterZone = ($horizDist > 220.0) || $isHubIsland;
				if(!$isMainIsland && !$isOuterZone){
					continue;
				}

				$outerMask = $isOuterZone ? $this->noiseOuter->noise2D($wx, $wz, true) : 0.0;
				if($isHubIsland){
					$hubBoost = max(0.0, 1.0 - ($hubDist / 42.0));
					$outerMask = max($outerMask, $hubBoost * 0.72);
				}elseif($isOuterZone && $outerMask < -0.14){
					continue;
				}

				$surfaceVar = $this->noiseSurface->noise2D($wx, $wz, true);
				$surfaceTop = $isMainIsland
					? (int) (64 + ($surfaceVar * 5.0) - max(0.0, ($horizDist - 52.0) * 0.16))
					: (int) (63 + ($surfaceVar * 4.5));
				$surfaceTop = max(50, min(74, $surfaceTop));

				$bottomMin = $isMainIsland ? 34 : 40;
				for($y = $bottomMin; $y <= $surfaceTop; ++$y){
					if($y >= $surfaceTop - 2){
						if($isMainIsland){
							$edgeRatio = $horizDist / 94.0;
							if($edgeRatio <= 0.90 || ($noise[$x][$z][$y] > ($edgeRatio - 0.85) * 1.4)){
								$chunk->setBlockId($x, $y, $z, BlockIds::END_STONE);
							}
						}else{
							if($outerMask > -0.05 || $noise[$x][$z][$y] > 0.05){
								$chunk->setBlockId($x, $y, $z, BlockIds::END_STONE);
							}
						}
						continue;
					}

					// Smooth BetterEnd tapered floating island underside
					$depthFrac = ($surfaceTop - $y) / max(1.0, (float) ($surfaceTop - $bottomMin));
					$taper = $depthFrac * $depthFrac;
					if($isMainIsland){
						$edge = $horizDist / 94.0;
						$score = (1.0 - ($edge * $edge)) * 0.78 + ($noise[$x][$z][$y] * 0.34) - ($taper * 0.85);
					}else{
						$score = ($outerMask + 0.18) * 0.88 + ($noise[$x][$z][$y] * 0.32) - ($taper * 0.95);
					}

					if($score > 0.08){
						$chunk->setBlockId($x, $y, $z, BlockIds::END_STONE);
					}
				}
			}
		}

		foreach($this->generationPopulators as $populator){
			$populator->populate($this->level, $chunkX, $chunkZ, $this->random);
		}
	}

	public function populateChunk(int $chunkX, int $chunkZ) : void{
		$this->random->setSeed(0xa6fe78dc ^ ($chunkX << 8) ^ $chunkZ ^ $this->level->getSeed());
		foreach($this->populators as $populator){
			$populator->populate($this->level, $chunkX, $chunkZ, $this->random);
		}
	}

	public function getSpawn() : Vector3{
		foreach([[18, 18], [24, 0], [0, 24], [-18, -18], [0, 0]] as [$wx, $wz]){
			for($y = 92; $y >= 44; --$y){
				$id = $this->level->getBlockIdAt($wx, $y, $wz);
				if(
					($id === Block::END_STONE || $id === Block::OBSIDIAN) &&
					$this->level->getBlockIdAt($wx, $y + 1, $wz) === Block::AIR &&
					$this->level->getBlockIdAt($wx, $y + 2, $wz) === Block::AIR
				){
					return new Vector3($wx + 0.5, $y + 1, $wz + 0.5);
				}
			}
		}
		return new Vector3(18.5, 65.0, 18.5);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
