<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\level\generator\populator;

use pocketmine\block\Block;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\ender\Ender;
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
		$enderGen = Ender::forSeed($seed);
		$out = new ClippedChunkManager($level, $chunkX, $chunkZ);

		$this->tryExitPortal($out, $enderGen, $chunkX, $chunkZ);
		$this->tryObsidianPillars($out, $chunkX, $chunkZ, $seed);
		$this->tryGatewayShrine($out, $enderGen, $chunkX, $chunkZ, 72, 0);
		$this->tryGatewayShrine($out, $enderGen, $chunkX, $chunkZ, 1024, 0);
		$this->tryOuterEndCities($out, $chunkX, $chunkZ, $seed, $enderGen);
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

	private function tryExitPortal(ClippedChunkManager $out, Ender $enderGen, int $chunkX, int $chunkZ) : void{
		if(!$this->overlapsChunk(-5, -5, 5, 5, $chunkX, $chunkZ)){
			return;
		}
		// Deterministic baseY across all 4 chunks meeting at (0, 0) so exit portal is 100% symmetrical
		$baseY = $enderGen->sampleSurfaceTop(0, 0);
		if($baseY < 50){
			$baseY = 64;
		}
		for($dx = -3; $dx <= 3; ++$dx){
			for($dz = -3; $dz <= 3; ++$dz){
				$ax = abs($dx);
				$az = abs($dz);
				if(($ax + $az) > 4){
					continue;
				}
				// Ground basin on End Stone slopes without leaving floating gaps
				for($gy = $baseY - 3; $gy < $baseY; ++$gy){
					if($out->contains($dx, $dz) && $out->getBlockIdAt($dx, $gy, $dz) === Block::AIR){
						$this->set($out, $dx, $gy, $dz, Block::END_STONE);
					}
				}
				$this->set($out, $dx, $baseY, $dz, Block::BEDROCK);
				$this->fillBox($out, $dx, $baseY + 1, $dz, $dx, $baseY + 8, $dz, Block::AIR);

				$isRim = (($ax === 3 && $az <= 1) || ($az === 3 && $ax <= 1) || ($ax === 2 && $az === 2));
				if($isRim){
					$this->set($out, $dx, $baseY + 1, $dz, Block::BEDROCK);
				}elseif($dx !== 0 || $dz !== 0){
					$this->set($out, $dx, $baseY + 1, $dz, Block::END_PORTAL);
				}
			}
		}
		// Central symmetrical Bedrock column topped by Dragon Egg & 4 wall torches
		for($dy = 1; $dy <= 4; ++$dy){
			$this->set($out, 0, $baseY + $dy, 0, Block::BEDROCK);
		}
		$this->set($out, 0, $baseY + 5, 0, Block::DRAGON_EGG);
		$this->set($out, 1, $baseY + 3, 0, Block::TORCH, 1);
		$this->set($out, -1, $baseY + 3, 0, Block::TORCH, 2);
		$this->set($out, 0, $baseY + 3, 1, Block::TORCH, 3);
		$this->set($out, 0, $baseY + 3, -1, Block::TORCH, 4);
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

			for($dx = -$radius; $dx <= $radius; ++$dx){
				for($dz = -$radius; $dz <= $radius; ++$dz){
					if(($dx * $dx + $dz * $dz) <= $rSq){
						for($y = 44; $y <= $topY; ++$y){
							$this->set($out, $px + $dx, $y, $pz + $dz, Block::OBSIDIAN);
						}
						$this->fillBox($out, $px + $dx, $topY + 1, $pz + $dz, $px + $dx, $topY + 6, $pz + $dz, Block::AIR);
					}
				}
			}
			// Clean Vanilla Bedrock altar cap (no stray End Bricks ears)
			$this->set($out, $px, $topY + 1, $pz, Block::BEDROCK);
			$this->set($out, $px, $topY + 2, $pz, Block::END_ROD, 1);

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

	private function tryGatewayShrine(ClippedChunkManager $out, Ender $enderGen, int $chunkX, int $chunkZ, int $gx, int $gz) : void{
		if(!$this->overlapsChunk($gx - 4, $gz - 4, $gx + 4, $gz + 4, $chunkX, $chunkZ)){
			return;
		}

		// Deterministic floorY across adjacent chunks (critical at (72, 0) and (1024, 0) chunk borders!)
		$floorY = $enderGen->sampleSurfaceTop($gx, $gz);
		if($floorY < 50){
			$floorY = 63;
		}
		// Symmetrical circular End Stone Bricks & End Stone landing platform
		for($dx = -3; $dx <= 3; ++$dx){
			for($dz = -3; $dz <= 3; ++$dz){
				$d2 = ($dx * $dx) + ($dz * $dz);
				if($d2 <= 10){
					$this->set($out, $gx + $dx, $floorY - 1, $gz + $dz, Block::END_STONE);
					$this->set($out, $gx + $dx, $floorY, $gz + $dz, ($d2 <= 5) ? Block::END_BRICKS : Block::END_STONE);
					$this->fillBox($out, $gx + $dx, $floorY + 1, $gz + $dz, $gx + $dx, $floorY + 8, $gz + $dz, Block::AIR);
				}
			}
		}

		// Symmetrical 4-way walk-in Vanilla-style Bedrock cage holding End Gateway core at floorY + 2
		$coreY = $floorY + 2;
		foreach([[0, 0], [1, 0], [-1, 0], [0, 1], [0, -1]] as [$bx, $bz]){
			$this->set($out, $gx + $bx, $floorY, $gz + $bz, Block::BEDROCK);
			$this->set($out, $gx + $bx, $coreY + 2, $gz + $bz, Block::BEDROCK);
		}
		foreach([[1, 0], [-1, 0], [0, 1], [0, -1]] as [$bx, $bz]){
			$this->set($out, $gx + $bx, $coreY + 1, $gz + $bz, Block::BEDROCK);
		}
		$this->set($out, $gx, $coreY + 1, $gz, Block::AIR);
		$this->set($out, $gx, $coreY, $gz, Block::END_GATEWAY);
		// Symmetrical End Rod corner posts
		foreach([[2, 2], [2, -2], [-2, 2], [-2, -2]] as [$rx, $rz]){
			$this->set($out, $gx + $rx, $floorY + 1, $gz + $rz, Block::END_ROD, 1);
		}
	}

	private function tryOuterEndCities(ClippedChunkManager $out, int $chunkX, int $chunkZ, int $seed, Ender $enderGen) : void{

		// Fixed showcase End City + End Ship next to the Outer End Return Gateway (1024, 0)
		$this->tryBuildEndCityCluster($out, $chunkX, $chunkZ, 1052, 8, $seed ^ 0x1024, true, $enderGen, true);

		$region = 384; // 24 chunks apart cleanly, margin 96 -> minimum 192+ blocks separation
		$margin = 96;
		$span = $region - ($margin * 2);
		$wx = $chunkX << 4;
		$wz = $chunkZ << 4;
		$rxBase = self::floorDiv($wx, $region);
		$rzBase = self::floorDiv($wz, $region);

		for($drx = -1; $drx <= 1; ++$drx){
			for($drz = -1; $drz <= 1; ++$drz){
				$rx = $rxBase + $drx;
				$rz = $rzBase + $drz;
				$h = self::regionHash($rx, $rz, $seed, 0xE1DC17);
				if(($h % 100) >= 65){
					continue;
				}

				$cx = ($rx * $region) + $margin + (($h >> 4) % $span);
				$cz = ($rz * $region) + $margin + (($h >> 12) % $span);
				if(abs($cx - 1052) < 160 && abs($cz - 8) < 160){
					continue; // Keep showcase End City unobstructed
				}
				if((($cx * $cx) + ($cz * $cz)) < (900 * 900)){
					continue;
				}
				$this->tryBuildEndCityCluster($out, $chunkX, $chunkZ, $cx, $cz, $h, ($h % 3) === 0, $enderGen, false);
			}
		}
	}

	private function tryBuildEndCityCluster(ClippedChunkManager $out, int $chunkX, int $chunkZ, int $cx, int $cz, int $hash, bool $withShip, Ender $enderGen, bool $isShowcase = false) : void{
		// Full bounds: main tower [cx-8..cx+8, cz-8..cz+8] + East bridge/ship/fat tower up to [cx+49, cz-8..cz+8]
		if(!$this->overlapsChunk($cx - 12, $cz - 12, $cx + 49, $cz + 12, $chunkX, $chunkZ)){
			return;
		}
		$baseY = $enderGen->sampleSurfaceTop($cx, $cz);
		if($isShowcase){
			$baseY = $baseY >= 48 ? $baseY : 63;
		}else{
			if($baseY < 48){
				return; // Never generate floating End Cities in empty void
			}
			$minY = $baseY;
			$maxY = $baseY;
			foreach([[-6, -6], [6, -6], [-6, 6], [6, 6], [0, -6], [0, 6], [-6, 0], [6, 0]] as [$dx, $dz]){
				$cy = $enderGen->sampleSurfaceTop($cx + $dx, $cz + $dz);
				if($cy < 48){
					return; // Do not overhang void cliffs on tower footprint
				}
				if($cy < $minY) $minY = $cy;
				if($cy > $maxY) $maxY = $cy;
			}
			if(($maxY - $minY) > 6){
				return;
			}
			$baseY = $minY + 1;
		}

		$this->buildEndCityFromNbt($out, $cx, $baseY, $cz, $hash, $withShip);
	}

	private function buildEndCityFromNbt(ClippedChunkManager $out, int $cx, int $baseY, int $cz, int $hash, bool $withShip) : void{
		// Level 1: Mojang base_floor (10x4x10) grounded firmly onto End Stone
		$ox = $cx - 5;
		$oz = $cz - 5;
		for($dx = 0; $dx < 10; ++$dx){
			for($dz = 0; $dz < 10; ++$dz){
				for($dy = 1; $dy <= 6; ++$dy){
					if(!$out->contains($ox + $dx, $oz + $dz)){
						continue;
					}
					$under = $out->getBlockIdAt($ox + $dx, $baseY - $dy, $oz + $dz);
					if($under === Block::AIR){
						$out->setBlockIdAt($ox + $dx, $baseY - $dy, $oz + $dz, Block::END_BRICKS);
					}else{
						break;
					}
				}
			}
		}

		$rot = ($hash >> 4) & 3;
		VanillaNbtStructure::place($out, "end_city/base_floor", $ox, $baseY, $oz, $rot, true, $hash);

		// Clear base interior ceiling center & stack second_floor flush at $baseY (y=1..3 stairwell, y=4..7 room)
		$secondName = ($hash & 1) === 0 ? "end_city/second_floor_1" : "end_city/second_floor_2";
		VanillaNbtStructure::place($out, $secondName, $cx - 6, $baseY, $cz - 6, $rot, false, $hash >> 1);

		// Stack third_floor flush at $baseY + 4 (y=1..3 stairwell, y=4..7 room = $baseY + 8 .. $baseY + 11)
		$thirdName = (($hash >> 1) & 1) === 0 ? "end_city/third_floor_1" : "end_city/third_floor_2";
		VanillaNbtStructure::place($out, $thirdName, $cx - 7, $baseY + 4, $cz - 7, $rot, false, $hash >> 2);

		// Roof over third_floor ($baseY + 12) + optional upper spire tower cleanly anchored on top
		VanillaNbtStructure::place($out, "end_city/third_roof", $cx - 8, $baseY + 12, $cz - 8, $rot, false, $hash >> 3);
		if(($hash & 3) !== 0 && $baseY <= 76){
			VanillaNbtStructure::place($out, "end_city/tower_base", $cx - 3, $baseY + 9, $cz - 3, $rot, false, $hash >> 3);
			VanillaNbtStructure::place($out, "end_city/tower_piece", $cx - 3, $baseY + 16, $cz - 3, $rot, false, $hash >> 4);
			VanillaNbtStructure::place($out, "end_city/tower_floor", $cx - 3, $baseY + 20, $cz - 3, $rot, false, $hash >> 5);
			VanillaNbtStructure::place($out, "end_city/tower_top", $cx - 4, $baseY + 24, $cz - 4, $rot, false, $hash >> 6);
		}

		// East bridge wing flush with third_floor floor ($baseY + 8 = bridge y=1) + open doorway on East wall
		$bridgeY = min(90, $baseY + 7);
		$doorFloorY = $bridgeY + 1;
		for($dy = $doorFloorY; $dy <= $doorFloorY + 2; ++$dy){
			for($dz = -1; $dz <= 1; ++$dz){
				$this->set($out, $cx + 5, $dy, $cz + $dz, Block::AIR);
				$this->set($out, $cx + 6, $dy, $cz + $dz, Block::AIR);
			}
		}
		VanillaNbtStructure::place($out, "end_city/bridge_piece", $cx + 7, $bridgeY, $cz - 2, 1, true, $hash);
		VanillaNbtStructure::place($out, "end_city/bridge_piece", $cx + 11, $bridgeY, $cz - 2, 1, true, $hash);
		VanillaNbtStructure::place($out, "end_city/bridge_end", $cx + 15, $bridgeY, $cz - 2, 1, true, $hash);

		if($withShip){
			// Mojang end_city/ship.nbt (13x24x29) stern deck y=7 aligns flush at $bridgeY + 1 ($bridgeY - 6)
			VanillaNbtStructure::place($out, "end_city/ship", $cx + 17, $bridgeY - 6, $cz - 6, 1, false, $hash);
		}else{
			VanillaNbtStructure::place($out, "end_city/fat_tower_base", $cx + 17, $bridgeY, $cz - 6, 1, false, $hash);
			VanillaNbtStructure::place($out, "end_city/fat_tower_middle", $cx + 17, $bridgeY + 4, $cz - 6, 1, false, $hash >> 2);
			VanillaNbtStructure::place($out, "end_city/fat_tower_top", $cx + 15, $bridgeY + 12, $cz - 8, 1, false, $hash >> 3);
		}
	}

	private function tryChorusGroves(ClippedChunkManager $out, int $chunkX, int $chunkZ, int $seed) : void{
		$baseX = $chunkX << 4;
		$baseZ = $chunkZ << 4;
		$r = new Random(self::regionHash($chunkX, $chunkZ, $seed, 0xC40405));
		$wxCenter = $baseX + 8;
		$wzCenter = $baseZ + 8;
		if((($wxCenter * $wxCenter) + ($wzCenter * $wzCenter)) < (900 * 900)){
			return;
		}
		if(abs($wxCenter - 1068) <= 44 && abs($wzCenter - 8) <= 24){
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
			// Never grow Chorus inside an End City footprint (only bare natural End Stone)
			if($out->getBlockIdAt($wx, $top + 1, $wz) !== Block::AIR || $out->getBlockIdAt($wx, $top + 2, $wz) !== Block::AIR){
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
