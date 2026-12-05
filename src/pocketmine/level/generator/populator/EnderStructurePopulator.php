<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\level\generator\populator;

use pocketmine\block\Block;
use pocketmine\block\Quartz;
use pocketmine\level\ChunkManager;
use pocketmine\utils\Random;
use function abs;
use function cos;
use function floor;
use function max;
use function min;
use function round;
use function sin;

/**
 * Deterministic, chunk-clipped End structure generator:
 * - Symmetrical ring of 10 cylindrical Obsidian Pillars (Y<=98 for 0.14/0.15 compatibility, NO Ender Dragon)
 * - Main Island Exit Portal Shrine with Dragon Egg & End Rod lanterns
 * - Main Island End Gateway (72, y, 0) <-> Outer End Return Gateway (1024, y, 0)
 * - Outer End Cities & End Ships built from native Purpur, End Stone Bricks, End Rods, and Loot Chests
 * - Fractal Chorus Fruit groves using native Chorus Plant & Chorus Flower blocks
 *   (automatically converted by Block::getBlockProtocol for 0.14 / 0.15.10 clients)
 */
class EnderStructurePopulator extends Populator{

	private static function floorDiv(int $a, int $b) : int{
		return (int) floor($a / $b);
	}

	private static function regionHash(int $rx, int $rz, int $seed, int $salt) : int{
		$h = (($rx * 374761393) + ($rz * 668265263) + ($seed & 0xffffffff) + ($salt * 2654435761)) & 0x7fffffff;
		$h = (($h ^ ($h >> 13)) * 1274126177) & 0x7fffffff;
		return ($h ^ ($h >> 16)) & 0x7fffffff;
	}

	private function overlapsChunk(int $minX, int $minZ, int $maxX, int $maxZ, int $chunkX, int $chunkZ) : bool{
		$cMinX = $chunkX << 4;
		$cMaxX = $cMinX + 15;
		$cMinZ = $chunkZ << 4;
		$cMaxZ = $cMinZ + 15;
		return ($maxX >= $cMinX) and ($minX <= $cMaxX) and ($maxZ >= $cMinZ) and ($minZ <= $cMaxZ);
	}

	public function populate(ChunkManager $level, int $chunkX, int $chunkZ, Random $random) : void{
		$seed = $level->getSeed();
		$out = new ClippedChunkManager($level, $chunkX, $chunkZ);

		$this->tryExitPortal($out, $chunkX, $chunkZ);
		$this->tryObsidianPillars($out, $chunkX, $chunkZ, $seed);
		$this->tryGatewayShrine($out, $chunkX, $chunkZ, 72, 0);
		$this->tryGatewayShrine($out, $chunkX, $chunkZ, 1024, 0);
		$this->tryOuterEndCities($out, $chunkX, $chunkZ, $seed);
		$this->tryChorusGroves($out, $chunkX, $chunkZ, $seed);
	}

	private function set(ClippedChunkManager $out, int $x, int $y, int $z, int $id, int $meta = 0) : void{
		if($y <= 1 or $y >= 125 or !$out->contains($x, $z)){
			return;
		}
		$out->setBlockIdAt($x, $y, $z, $id);
		$out->setBlockDataAt($x, $y, $z, $meta);
	}

	private function fillBox(ClippedChunkManager $out, int $x1, int $y1, int $z1, int $x2, int $y2, int $z2, int $id, int $meta = 0) : void{
		$minX = max($out->getMinX(), min($x1, $x2));
		$maxX = min($out->getMaxX(), max($x1, $x2));
		$minZ = max($out->getMinZ(), min($z1, $z2));
		$maxZ = min($out->getMaxZ(), max($z1, $z2));
		if($minX > $maxX or $minZ > $maxZ){
			return;
		}
		$minY = max(2, min($y1, $y2));
		$maxY = min(124, max($y1, $y2));
		for($x = $minX; $x <= $maxX; ++$x){
			for($z = $minZ; $z <= $maxZ; ++$z){
				for($y = $minY; $y <= $maxY; ++$y){
					$out->setBlockIdAt($x, $y, $z, $id);
					$out->setBlockDataAt($x, $y, $z, $meta);
				}
			}
		}
	}

	private function findTopEndStone(ChunkManager $level, int $wx, int $wz, int $minY = 38, int $maxY = 88) : int{
		for($y = $maxY; $y >= $minY; --$y){
			if($level->getBlockIdAt($wx, $y, $wz) === Block::END_STONE){
				return $y;
			}
		}
		return -1;
	}

	private function tryExitPortal(ClippedChunkManager $out, int $chunkX, int $chunkZ) : void{
		if(!$this->overlapsChunk(-4, -4, 4, 4, $chunkX, $chunkZ)){
			return;
		}
		$baseY = 64;
		for($y = 85; $y >= 46; --$y){
			if($out->getBlockIdAt(0, $y, 0) === Block::END_STONE){
				$baseY = $y;
				break;
			}
		}
		for($dx = -3; $dx <= 3; ++$dx){
			for($dz = -3; $dz <= 3; ++$dz){
				$d2 = ($dx * $dx) + ($dz * $dz);
				if($d2 <= 10){
					$this->set($out, $dx, $baseY, $dz, Block::BEDROCK);
					$this->fillBox($out, $dx, $baseY + 1, $dz, $dx, $baseY + 6, $dz, Block::AIR);
					if($d2 >= 7){
						$this->set($out, $dx, $baseY + 1, $dz, Block::BEDROCK);
					}elseif($d2 >= 1 && $d2 <= 5){
						$this->set($out, $dx, $baseY + 1, $dz, Block::END_BRICKS);
					}
				}
			}
		}
		// Central bedrock column topped by Dragon Egg + 4 End Rod lanterns
		for($dy = 1; $dy <= 4; ++$dy){
			$this->set($out, 0, $baseY + $dy, 0, Block::BEDROCK);
		}
		$this->set($out, 0, $baseY + 5, 0, Block::DRAGON_EGG);
		$this->set($out, 1, $baseY + 3, 0, Block::END_ROD, 1);
		$this->set($out, -1, $baseY + 3, 0, Block::END_ROD, 1);
		$this->set($out, 0, $baseY + 3, 1, Block::END_ROD, 1);
		$this->set($out, 0, $baseY + 3, -1, Block::END_ROD, 1);
	}

	private function tryObsidianPillars(ClippedChunkManager $out, int $chunkX, int $chunkZ, int $seed) : void{
		// Regular decagon ring of 10 symmetrical cylindrical Obsidian Pillars at radius 42
		$heights = [80, 84, 88, 92, 96, 82, 86, 90, 94, 98];
		for($i = 0; $i < 10; ++$i){
			$angle = ($i * 6.28318530718) / 10.0;
			$px = (int) round(cos($angle) * 42.0);
			$pz = (int) round(sin($angle) * 42.0);
			$radius = ($i % 2 === 0) ? 3 : 2;
			$rSq = ($radius * $radius) + 1;

			if(!$this->overlapsChunk($px - $radius - 1, $pz - $radius - 1, $px + $radius + 1, $pz + $radius + 1, $chunkX, $chunkZ)){
				continue;
			}

			$topY = $heights[$i];
			$caged = ($i === 1 || $i === 6);

			// Solidify a neat End Stone & Obsidian footing down to Y=46, cylinder cleanly to $topY
			for($dx = -$radius; $dx <= $radius; ++$dx){
				for($dz = -$radius; $dz <= $radius; ++$dz){
					if(($dx * $dx + $dz * $dz) <= $rSq){
						for($y = 46; $y <= $topY; ++$y){
							$this->set($out, $px + $dx, $y, $pz + $dz, Block::OBSIDIAN);
						}
					}
				}
			}
			// Symmetrical Bedrock altar + End Rod / Glowstone beacon cap (NO Ender Dragon)
			$this->set($out, $px, $topY + 1, $pz, Block::BEDROCK);
			$this->set($out, $px, $topY + 2, $pz, Block::END_ROD, 1);
			$this->set($out, $px + 1, $topY + 1, $pz, Block::END_BRICKS);
			$this->set($out, $px - 1, $topY + 1, $pz, Block::END_BRICKS);
			$this->set($out, $px, $topY + 1, $pz + 1, Block::END_BRICKS);
			$this->set($out, $px, $topY + 1, $pz - 1, Block::END_BRICKS);

			if($caged){
				for($dy = 1; $dy <= 3; ++$dy){
					for($dx = -2; $dx <= 2; ++$dx){
						for($dz = -2; $dz <= 2; ++$dz){
							if(abs($dx) === 2 || abs($dz) === 2){
								$this->set($out, $px + $dx, $topY + $dy, $pz + $dz, Block::IRON_BARS);
							}
						}
					}
				}
			}
		}
	}

	private function tryGatewayShrine(ClippedChunkManager $out, int $chunkX, int $chunkZ, int $gx, int $gz) : void{
		if(!$this->overlapsChunk($gx - 4, $gz - 4, $gx + 4, $gz + 4, $chunkX, $chunkZ)){
			return;
		}

		$floorY = $this->findTopEndStone($out, $gx, $gz, 48, 80);
		if($floorY < 0){
			$floorY = 63;
		}
		// Ensure tidy End Bricks & End Stone landing platform
		for($dx = -3; $dx <= 3; ++$dx){
			for($dz = -3; $dz <= 3; ++$dz){
				$d2 = ($dx * $dx) + ($dz * $dz);
				if($d2 <= 10){
					$this->set($out, $gx + $dx, $floorY - 1, $gz + $dz, Block::END_STONE);
					$this->set($out, $gx + $dx, $floorY, $gz + $dz, ($d2 <= 4) ? Block::END_BRICKS : Block::END_STONE);
					$this->fillBox($out, $gx + $dx, $floorY + 1, $gz + $dz, $gx + $dx, $floorY + 8, $gz + $dz, Block::AIR);
				}
			}
		}

		// Vanilla-style suspended Bedrock diamond cage holding Block::END_GATEWAY core at floorY + 3
		$centerY = $floorY + 3;
		for($dy = -2; $dy <= 2; ++$dy){
			$layerY = $centerY + $dy;
			if(abs($dy) === 2){
				foreach([[0, 0], [1, 0], [-1, 0], [0, 1], [0, -1]] as [$bx, $bz]){
					$this->set($out, $gx + $bx, $layerY, $gz + $bz, Block::BEDROCK);
				}
			}elseif(abs($dy) === 1){
				foreach([[1, 0], [-1, 0], [0, 1], [0, -1]] as [$bx, $bz]){
					$this->set($out, $gx + $bx, $layerY, $gz + $bz, Block::BEDROCK);
				}
				$this->set($out, $gx, $layerY, $gz, Block::AIR);
			}else{
				// Core walk-in End Gateway block (accessible from all 4 cardinal sides)
				$this->set($out, $gx, $layerY, $gz, Block::END_GATEWAY);
				$this->set($out, $gx + 1, $layerY, $gz, Block::AIR);
				$this->set($out, $gx - 1, $layerY, $gz, Block::AIR);
				$this->set($out, $gx, $layerY, $gz + 1, Block::AIR);
				$this->set($out, $gx, $layerY, $gz - 1, Block::AIR);
			}
		}
		// Walk-up step & End Rod beacons so players can walk straight into floorY+3 or see it afar
		$this->set($out, $gx + 2, $floorY + 1, $gz, Block::END_BRICKS);
		$this->set($out, $gx + 1, $floorY + 1, $gz, Block::PURPUR_BLOCK);
		$this->set($out, $gx + 2, $floorY + 1, $gz + 2, Block::END_ROD, 1);
		$this->set($out, $gx + 2, $floorY + 1, $gz - 2, Block::END_ROD, 1);
		$this->set($out, $gx - 2, $floorY + 1, $gz + 2, Block::END_ROD, 1);
		$this->set($out, $gx - 2, $floorY + 1, $gz - 2, Block::END_ROD, 1);
	}

	private function tryOuterEndCities(ClippedChunkManager $out, int $chunkX, int $chunkZ, int $seed) : void{
		// Fixed showcase End City + End Ship next to the Outer End Return Gateway (1024, 0)
		$this->tryBuildEndCityCluster($out, $chunkX, $chunkZ, 1052, 8, $seed ^ 0x1024, true);

		$region = 256;
		$wx = $chunkX << 4;
		$wz = $chunkZ << 4;
		$rxBase = self::floorDiv($wx, $region);
		$rzBase = self::floorDiv($wz, $region);

		for($drx = -1; $drx <= 1; ++$drx){
			for($drz = -1; $drz <= 1; ++$drz){
				$rx = $rxBase + $drx;
				$rz = $rzBase + $drz;
				$h = self::regionHash($rx, $rz, $seed, 0xE1DC17);
				if(($h % 100) >= 62){
					continue;
				}

				$cx = ($rx * $region) + 64 + (($h >> 4) % 128);
				$cz = ($rz * $region) + 64 + (($h >> 12) % 128);
				if((($cx * $cx) + ($cz * $cz)) < (240 * 240)){
					continue;
				}
				if(abs($cx - 1052) < 60 && abs($cz - 8) < 60){
					continue; // Avoid overlapping showcase city
				}
				$this->tryBuildEndCityCluster($out, $chunkX, $chunkZ, $cx, $cz, $h, ($h % 3) === 0);
			}
		}
	}

	private function tryBuildEndCityCluster(ClippedChunkManager $out, int $chunkX, int $chunkZ, int $cx, int $cz, int $hash, bool $withShip) : void{
		if(!$this->overlapsChunk($cx - 22, $cz - 22, $cx + 22, $cz + 22, $chunkX, $chunkZ)){
			return;
		}
		$baseY = $this->findTopEndStone($out, $cx, $cz, 48, 86);
		if($baseY < 0){
			$baseY = 62;
			for($dx = -6; $dx <= 6; ++$dx){
				for($dz = -6; $dz <= 6; ++$dz){
					if(($dx * $dx + $dz * $dz) <= 38){
						$this->set($out, $cx + $dx, $baseY, $cz + $dz, Block::END_STONE);
						$this->set($out, $cx + $dx, $baseY - 1, $cz + $dz, Block::END_STONE);
					}
				}
			}
		}

		$this->buildEndCityTower($out, $cx, $baseY, $cz, $hash);
		if($withShip){
			$this->buildEndShip($out, $cx + 13, $baseY + 21, $cz);
		}
	}

	private function buildEndCityTower(ClippedChunkManager $out, int $cx, int $baseY, int $cz, int $hash) : void{
		// Foundation plinth & ground hall (7x7) in End Bricks, Purpur Block & Purpur Pillar
		$this->fillBox($out, $cx - 3, $baseY, $cz - 3, $cx + 3, $baseY, $cz + 3, Block::END_BRICKS);
		$this->fillBox($out, $cx - 2, $baseY + 1, $cz - 2, $cx + 2, $baseY + 6, $cz + 2, Block::AIR);

		for($dy = 1; $dy <= 6; ++$dy){
			for($i = -3; $i <= 3; ++$i){
				$isDoor = $dy <= 3 && abs($i) <= 1;
				if(!$isDoor){
					$blk = ($dy === 1 || $dy === 6) ? Block::END_BRICKS : Block::PURPUR_BLOCK;
					$this->set($out, $cx + $i, $baseY + $dy, $cz - 3, $blk);
					$this->set($out, $cx + $i, $baseY + $dy, $cz + 3, $blk);
					$this->set($out, $cx - 3, $baseY + $dy, $cz + $i, $blk);
					$this->set($out, $cx + 3, $baseY + $dy, $cz + $i, $blk);
				}
			}
			foreach([[-3, -3], [3, -3], [-3, 3], [3, 3]] as [$qx, $qz]){
				$this->set($out, $cx + $qx, $baseY + $dy, $cz + $qz, Block::PURPUR_BLOCK, Quartz::PILLAR);
			}
		}
		// Door lanterns
		$this->set($out, $cx - 2, $baseY + 3, $cz - 4, Block::END_ROD, 1);
		$this->set($out, $cx + 2, $baseY + 3, $cz - 4, Block::END_ROD, 1);
		$this->fillBox($out, $cx - 3, $baseY + 7, $cz - 3, $cx + 3, $baseY + 7, $cz + 3, Block::PURPUR_BLOCK);

		// Upper tower spire with Purpur Pillar corners, End Rod lighting, and spiral Purpur Stairs
		$spireTop = min(114, $baseY + 21);
		for($y = $baseY + 8; $y <= $spireTop; ++$y){
			for($dx = -2; $dx <= 2; ++$dx){
				for($dz = -2; $dz <= 2; ++$dz){
					$edge = abs($dx) === 2 || abs($dz) === 2;
					if(!$edge){
						$this->set($out, $cx + $dx, $y, $cz + $dz, Block::AIR);
						continue;
					}
					$corner = abs($dx) === 2 && abs($dz) === 2;
					if($corner){
						$this->set($out, $cx + $dx, $y, $cz + $dz, Block::PURPUR_BLOCK, Quartz::PILLAR);
					}else{
						$this->set($out, $cx + $dx, $y, $cz + $dz, (($y & 3) === 0) ? Block::END_BRICKS : Block::PURPUR_BLOCK);
					}
				}
			}
			$stepIdx = ($y - $baseY) & 3;
			[$sx, $sz, $stairMeta] = match($stepIdx){
				0 => [1, 1, 0],
				1 => [-1, 1, 2],
				2 => [-1, -1, 1],
				default => [1, -1, 3],
			};
			$this->set($out, $cx + $sx, $y, $cz + $sz, Block::PURPUR_STAIRS, $stairMeta);
			if(($y % 6) === 0){
				$this->set($out, $cx, $y, $cz - 1, Block::END_ROD, 1);
			}
		}

		// Crown treasure hall + End Bridge toward Ship
		$this->fillBox($out, $cx - 4, $spireTop + 1, $cz - 4, $cx + 4, $spireTop + 1, $cz + 4, Block::END_BRICKS);
		$this->fillBox($out, $cx - 3, $spireTop + 2, $cz - 3, $cx + 3, $spireTop + 6, $cz + 3, Block::AIR);
		for($dy = 2; $dy <= 5; ++$dy){
			foreach([[-4, -4], [4, -4], [-4, 4], [4, 4]] as [$px, $pz]){
				$this->set($out, $cx + $px, $spireTop + $dy, $cz + $pz, Block::PURPUR_BLOCK, Quartz::PILLAR);
			}
			for($i = -3; $i <= 3; ++$i){
				if(abs($i) > 1 || $dy > 3){
					$this->set($out, $cx + $i, $spireTop + $dy, $cz - 4, Block::PURPUR_BLOCK);
					$this->set($out, $cx + $i, $spireTop + $dy, $cz + 4, Block::PURPUR_BLOCK);
					$this->set($out, $cx - 4, $spireTop + $dy, $cz + $i, Block::PURPUR_BLOCK);
					$this->set($out, $cx + 4, $spireTop + $dy, $cz + $i, Block::PURPUR_BLOCK);
				}
			}
		}
		$this->fillBox($out, $cx - 4, $spireTop + 6, $cz - 4, $cx + 4, $spireTop + 6, $cz + 4, Block::PURPUR_BLOCK);
		$this->fillBox($out, $cx - 2, $spireTop + 7, $cz - 2, $cx + 2, $spireTop + 7, $cz + 2, Block::END_BRICKS);
		$this->set($out, $cx - 1, $spireTop + 2, $cz, Block::CHEST);
		$this->set($out, $cx + 1, $spireTop + 2, $cz, ($hash & 1) === 0 ? Block::ENDER_CHEST : Block::CHEST);
		$this->set($out, $cx, $spireTop + 5, $cz, Block::END_ROD, 0);
	}

	private function buildEndShip(ClippedChunkManager $out, int $cx, int $y, int $cz) : void{
		$y = min(110, $y);
		// Floating hull in Obsidian keel + Purpur hull + Purpur Stairs bow/stern + End Rod mast beacons
		for($dx = -6; $dx <= 6; ++$dx){
			$halfW = abs($dx) >= 5 ? 1 : (abs($dx) >= 3 ? 2 : 3);
			for($dz = -$halfW; $dz <= $halfW; ++$dz){
				$this->set($out, $cx + $dx, $y, $cz + $dz, Block::OBSIDIAN);
				$this->set($out, $cx + $dx, $y + 1, $cz + $dz, Block::PURPUR_BLOCK);
				if(abs($dz) === $halfW || abs($dx) === 6){
					$this->set($out, $cx + $dx, $y + 2, $cz + $dz, Block::PURPUR_STAIRS, ($dz < 0 ? 2 : 3));
				}else{
					$this->set($out, $cx + $dx, $y + 2, $cz + $dz, Block::AIR);
				}
			}
		}
		// Mast + sail crossbeam + glowing End Rod + Treasure Chest
		for($dy = 2; $dy <= 9; ++$dy){
			$this->set($out, $cx, $y + $dy, $cz, Block::PURPUR_BLOCK, Quartz::PILLAR);
		}
		for($dz = -2; $dz <= 2; ++$dz){
			$this->set($out, $cx, $y + 7, $cz + $dz, Block::END_BRICKS);
		}
		$this->set($out, $cx, $y + 10, $cz, Block::END_ROD, 1);
		$this->set($out, $cx - 4, $y + 2, $cz, Block::CHEST);
		$this->set($out, $cx + 5, $y + 2, $cz, Block::END_ROD, 1);
	}

	private function tryChorusGroves(ClippedChunkManager $out, int $chunkX, int $chunkZ, int $seed) : void{
		$baseX = $chunkX << 4;
		$baseZ = $chunkZ << 4;
		$r = new Random(self::regionHash($chunkX, $chunkZ, $seed, 0xC40405));
		$wxCenter = $baseX + 8;
		$wzCenter = $baseZ + 8;
		if((($wxCenter * $wxCenter) + ($wzCenter * $wzCenter)) < (210 * 210)){
			return;
		}
		$attempts = $r->nextBoundedInt(3);
		for($i = 0; $i < $attempts; ++$i){
			$wx = $baseX + 3 + $r->nextBoundedInt(10);
			$wz = $baseZ + 3 + $r->nextBoundedInt(10);
			$top = $this->findTopEndStone($out, $wx, $wz, 46, 86);
			if($top < 0){
				continue;
			}
			// Fractal branching Chorus Plant + Chorus Flower tree (safely clipped inside chunk)
			$trunkH = 2 + $r->nextBoundedInt(3);
			for($dy = 1; $dy <= $trunkH; ++$dy){
				$this->set($out, $wx, $top + $dy, $wz, Block::CHORUS_PLANT);
			}
			$branchCount = 1 + $r->nextBoundedInt(2);
			for($b = 0; $b < $branchCount; ++$b){
				[$dx, $dz] = match($r->nextBoundedInt(4)){
					0 => [1, 0],
					1 => [-1, 0],
					2 => [0, 1],
					default => [0, -1],
				};
				$bx = $wx + $dx;
				$bz = $wz + $dz;
				$by = $top + $trunkH;
				$this->set($out, $bx, $by, $bz, Block::CHORUS_PLANT);
				$up = 1 + $r->nextBoundedInt(3);
				for($u = 1; $u <= $up; ++$u){
					$this->set($out, $bx, $by + $u, $bz, Block::CHORUS_PLANT);
				}
				$this->set($out, $bx, $by + $up + 1, $bz, Block::CHORUS_FLOWER, 5);
			}
			$this->set($out, $wx, $top + $trunkH + 1, $wz, Block::CHORUS_FLOWER, 5);
		}
	}
}
