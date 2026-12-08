<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\level\generator\ender;

use pocketmine\block\Block;
use pocketmine\level\biome\Biome;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\Generator;
use pocketmine\level\generator\InvalidGeneratorOptionsException;
use pocketmine\level\generator\noise\Simplex;
use pocketmine\level\generator\populator\EnderStructurePopulator;
use pocketmine\level\generator\populator\Populator;
use pocketmine\math\Vector3;
use pocketmine\utils\Random;
use function max;
use function min;
use function sqrt;

class Ender extends Generator{

	private const MAIN_ISLAND_RADIUS = 104;
	private const OUTER_ISLANDS_START = 920;

	/** @var Populator[] */
	private array $populators = [];
	/** @var array<string, mixed> */
	private array $options = [];

	private Simplex $islandNoise;
	private Simplex $heightNoise;

	/**
	 * @throws InvalidGeneratorOptionsException
	 */
	public function __construct(array $options = []){
		$this->options = $options;
	}

	public function getName() : string{
		return "ender";
	}

	public function getWaterHeight() : int{
		return 0;
	}

	public function getSettings() : array{
		return $this->options;
	}

	public function init(ChunkManager $level, Random $random) : void{
		parent::init($level, $random);

		$seed = $random->getSeed();
		$this->islandNoise = new Simplex($random, 4, 0.5, 1 / 128);
		$this->heightNoise = new Simplex(new Random($seed ^ 0x454E4448), 3, 0.5, 1 / 48);
		$this->populators[] = new EnderStructurePopulator();
	}

	public function generateChunk(int $chunkX, int $chunkZ) : void{
		$this->random->setSeed(0xdeadbeef ^ ($chunkX << 8) ^ $chunkZ ^ $this->level->getSeed());

		$chunk = $this->level->getChunk($chunkX, $chunkZ);
		if($chunk === null){
			return;
		}

		$baseX = $chunkX << 4;
		$baseZ = $chunkZ << 4;

		for($x = 0; $x < 16; ++$x){
			$wx = $baseX + $x;
			for($z = 0; $z < 16; ++$z){
				$wz = $baseZ + $z;
				$chunk->setBiomeId($x, $z, Biome::HELL);

				$dist = sqrt((float) (($wx * $wx) + ($wz * $wz)));

				// 1. Main Dragon Island (vanilla central island around 0,0)
				if($dist <= self::MAIN_ISLAND_RADIUS + 6){
					$h = $this->heightNoise->getNoise2D((float) $wx, (float) $wz);
					$edgeTaper = max(0.0, 1.0 - ($dist / self::MAIN_ISLAND_RADIUS));
					$density = $edgeTaper + ($h * 0.16);
					if($density > 0.08){
						$topY = (int) (58 + min(8.0, $edgeTaper * 6.0) + ($h * 3.5));
						$thickness = (int) max(3.0, min(42.0, ($density * 38.0) + ($h * 6.0)));
						$bottomY = max(6, $topY - $thickness);
						$topY = min(72, $topY);
						for($y = $bottomY; $y <= $topY; ++$y){
							$chunk->setBlockId($x, $y, $z, Block::END_STONE);
						}
					}
					continue;
				}

				// 2. Vanilla Empty Void Ring between Main Island and Outer End Islands
				if($dist < self::OUTER_ISLANDS_START){
					continue;
				}

				// 3. Vanilla Outer End Island Archipelago (end_islands style flat-topped floating islands)
				$mask = $this->islandNoise->getNoise2D((float) $wx, (float) $wz);
				$detail = $this->heightNoise->getNoise2D((float) $wx, (float) $wz);

				// Ensure solid outer island plateau right around Outer End Return Gateway (1024..1075, 0)
				$gwDx = $wx - 1044;
				$gwDz = $wz - 6;
				$gwDist = sqrt((float) (($gwDx * $gwDx) + ($gwDz * $gwDz)));
				if($gwDist <= 42.0){
					$mask = max($mask, 0.45 - ($gwDist / 90.0));
				}

				if($mask > 0.08){
					$strength = min(1.0, ($mask - 0.08) * 2.2);
					$topY = (int) (56 + ($strength * 8.0) + ($detail * 2.5));
					$thickness = (int) max(2.0, min(24.0, ($strength * 20.0) + ($detail * 4.0)));
					$bottomY = max(24, $topY - $thickness);
					$topY = min(74, $topY);
					for($y = $bottomY; $y <= $topY; ++$y){
						$chunk->setBlockId($x, $y, $z, Block::END_STONE);
					}
				}
			}
		}
	}

	public function populateChunk(int $chunkX, int $chunkZ) : void{
		$this->random->setSeed(0xdeadbeef ^ ($chunkX << 8) ^ $chunkZ ^ $this->level->getSeed());
		foreach($this->populators as $populator){
			$populator->populate($this->level, $chunkX, $chunkZ, $this->random);
		}
	}

	public function getSpawn() : Vector3{
		$baseY = 64;
		for($y = 80; $y >= 40; --$y){
			$id = $this->level->getBlockIdAt(18, $y, 18);
			if($id === Block::END_STONE || $id === Block::OBSIDIAN){
				$baseY = $y + 1;
				break;
			}
		}
		return new Vector3(18.5, (float) $baseY, 18.5);
	}
}
