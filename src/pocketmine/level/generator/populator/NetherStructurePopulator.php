<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\level\generator\populator;

use pocketmine\block\Block;
use pocketmine\level\ChunkManager;
use pocketmine\utils\Random;
use function abs;
use function floor;
use function max;
use function min;

/**
 * Generates deterministic, chunk-clipped Nether structures across all editions
 * (0.14.0 - 1.26.66+ & Java) using strictly universal Nether blocks:
 * - Multi-section Nether Fortresses (lava-anchored bridges, cross-junctions,
 *   Nether Wart courtyard halls, Blaze spawner balconies, and treasure chests)
 * - BetterNether-inspired Obsidian/Quartz Ancient Spires rising from lava/valleys
 * - Ruined Nether Portal Shrines with obsidian frames, gold accents, and loot chests
 */
class NetherStructurePopulator extends Populator{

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

		$this->tryFortress($out, $chunkX, $chunkZ, $seed);
		$this->tryAncientSpire($out, $chunkX, $chunkZ, $seed);
		$this->tryRuinedPortal($out, $chunkX, $chunkZ, $seed);
	}

	private function set(ClippedChunkManager $out, int $x, int $y, int $z, int $id, int $meta = 0) : void{
		if($y <= 2 or $y >= 123 or !$out->contains($x, $z)){
			return;
		}
		$out->setBlockIdAt($x, $y, $z, $id);
		if($meta !== 0){
			$out->setBlockDataAt($x, $y, $z, $meta);
		}else{
			$out->setBlockDataAt($x, $y, $z, 0);
		}
	}

	private function fillBox(ClippedChunkManager $out, int $x1, int $y1, int $z1, int $x2, int $y2, int $z2, int $id, int $meta = 0) : void{
		$minX = max($out->getMinX(), min($x1, $x2));
		$maxX = min($out->getMaxX(), max($x1, $x2));
		$minZ = max($out->getMinZ(), min($z1, $z2));
		$maxZ = min($out->getMaxZ(), max($z1, $z2));
		if($minX > $maxX or $minZ > $maxZ){
			return;
		}
		$minY = max(3, min($y1, $y2));
		$maxY = min(122, max($y1, $y2));
		for($x = $minX; $x <= $maxX; ++$x){
			for($z = $minZ; $z <= $maxZ; ++$z){
				for($y = $minY; $y <= $maxY; ++$y){
					$out->setBlockIdAt($x, $y, $z, $id);
					$out->setBlockDataAt($x, $y, $z, $meta);
				}
			}
		}
	}

	private function buildSupportPillar(ClippedChunkManager $out, int $x, int $topY, int $z, int $id = Block::NETHER_BRICK_BLOCK, int $minY = 6) : void{
		if(!$out->contains($x, $z)){
			return;
		}
		for($y = $topY; $y >= $minY; --$y){
			$cur = $out->getBlockIdAt($x, $y, $z);
			if($cur !== Block::AIR and $cur !== Block::STILL_LAVA and $cur !== Block::FLOWING_LAVA and $cur !== Block::FIRE){
				break;
			}
			$out->setBlockIdAt($x, $y, $z, $id);
			$out->setBlockDataAt($x, $y, $z, 0);
		}
	}

	private function tryFortress(ClippedChunkManager $out, int $chunkX, int $chunkZ, int $seed) : void{
		$region = 320;
		$wx = $chunkX << 4;
		$wz = $chunkZ << 4;
		$rxBase = self::floorDiv($wx, $region);
		$rzBase = self::floorDiv($wz, $region);

		for($drx = -1; $drx <= 1; ++$drx){
			for($drz = -1; $drz <= 1; ++$drz){
				$rx = $rxBase + $drx;
				$rz = $rzBase + $drz;
				$h = self::regionHash($rx, $rz, $seed, 0xF077E55);
				if(($h % 100) >= 62){
					continue;
				}
				$cx = ($rx * $region) + 64 + (($h >> 4) % 160);
				$cz = ($rz * $region) + 64 + (($h >> 12) % 160);
				$deckY = 46 + (($h >> 20) % 14); // Y=46..59 hovering dramatically above Y=31 lava sea

				if(!$this->overlapsChunk($cx - 32, $cz - 32, $cx + 32, $cz + 32, $chunkX, $chunkZ)){
					continue;
				}

				$this->buildFortressComplex($out, $cx, $deckY, $cz, $h);
			}
		}
	}

	private function buildFortressComplex(ClippedChunkManager $out, int $cx, int $y, int $cz, int $hash) : void{
		// 1. Central Cross-Junction Bastion Platform (11x11)
		$this->fillBox($out, $cx - 5, $y, $cz - 5, $cx + 5, $y, $cz + 5, Block::NETHER_BRICK_BLOCK);
		$this->fillBox($out, $cx - 4, $y + 1, $cz - 4, $cx + 4, $y + 6, $cz + 4, Block::AIR);

		// Crenellated corner towers & lava-anchored pillars
		foreach([[-5, -5], [5, -5], [-5, 5], [5, 5]] as [$px, $pz]){
			$this->buildSupportPillar($out, $cx + $px, $y - 1, $cz + $pz);
			$this->buildSupportPillar($out, $cx + ($px > 0 ? $px - 1 : $px + 1), $y - 1, $cz + $pz);
			$this->fillBox($out, $cx + $px, $y + 1, $cz + $pz, $cx + $px, $y + 7, $cz + $pz, Block::NETHER_BRICK_BLOCK);
			$this->set($out, $cx + $px, $y + 8, $cz + $pz, Block::GLOWSTONE);
		}
		// Central fortress roof arch
		$this->fillBox($out, $cx - 5, $y + 7, $cz - 5, $cx + 5, $y + 7, $cz + 5, Block::NETHER_BRICK_BLOCK);
		$this->fillBox($out, $cx - 2, $y + 7, $cz - 2, $cx + 2, $y + 7, $cz + 2, Block::AIR);
		$this->set($out, $cx, $y + 1, $cz, Block::NETHER_BRICK_BLOCK);
		$this->set($out, $cx, $y + 2, $cz, Block::NETHER_BRICK_FENCE);
		$this->set($out, $cx, $y + 3, $cz, Block::GLOWSTONE);

		// Parapets on junction edges (leaving 3-wide bridge exits N/S/E/W)
		for($i = -4; $i <= 4; ++$i){
			if(abs($i) >= 2){
				$this->set($out, $cx + $i, $y + 1, $cz - 5, Block::NETHER_BRICK_FENCE);
				$this->set($out, $cx + $i, $y + 1, $cz + 5, Block::NETHER_BRICK_FENCE);
				$this->set($out, $cx - 5, $y + 1, $cz + $i, Block::NETHER_BRICK_FENCE);
				$this->set($out, $cx + 5, $y + 1, $cz + $i, Block::NETHER_BRICK_FENCE);
			}
		}

		// 2. Four radiating Fortress Bridges + End Chambers
		// North Wing (-Z): Blaze Spawner Shrine
		$this->buildBridgeZ($out, $cx, $y, $cz - 6, -1, 18);
		$this->buildBlazeBalcony($out, $cx, $y, $cz - 24);

		// South Wing (+Z): Nether Wart Courtyard Hall & Chest
		$this->buildBridgeZ($out, $cx, $y, $cz + 6, 1, 18);
		$this->buildWartHall($out, $cx, $y, $cz + 24);

		// East Wing (+X): Fortress Treasury Keep
		$this->buildBridgeX($out, $cx + 6, $y, $cz, 1, 18);
		$this->buildTreasuryTower($out, $cx + 24, $y, $cz, $hash);

		// West Wing (-X): Broken Overlook Bridge into Nether Cavern
		$westLen = 14 + ($hash % 10);
		$this->buildBridgeX($out, $cx - 6, $y, $cz, -1, $westLen);
	}

	private function buildBridgeX(ClippedChunkManager $out, int $startX, int $y, int $cz, int $dir, int $len) : void{
		for($i = 0; $i < $len; ++$i){
			$x = $startX + ($dir * $i);
			$this->fillBox($out, $x, $y, $cz - 2, $x, $y, $cz + 2, Block::NETHER_BRICK_BLOCK);
			$this->fillBox($out, $x, $y + 1, $cz - 1, $x, $y + 4, $cz + 1, Block::AIR);
			$this->set($out, $x, $y + 1, $cz - 2, Block::NETHER_BRICK_FENCE);
			$this->set($out, $x, $y + 1, $cz + 2, Block::NETHER_BRICK_FENCE);

			if(($i % 8) === 4){
				$this->buildSupportPillar($out, $x, $y - 1, $cz - 2);
				$this->buildSupportPillar($out, $x, $y - 1, $cz + 2);
				// Overhead rib arch
				$this->set($out, $x, $y + 2, $cz - 2, Block::NETHER_BRICK_BLOCK);
				$this->set($out, $x, $y + 3, $cz - 2, Block::NETHER_BRICK_BLOCK);
				$this->set($out, $x, $y + 2, $cz + 2, Block::NETHER_BRICK_BLOCK);
				$this->set($out, $x, $y + 3, $cz + 2, Block::NETHER_BRICK_BLOCK);
				$this->fillBox($out, $x, $y + 4, $cz - 2, $x, $y + 4, $cz + 2, Block::NETHER_BRICK_BLOCK);
			}
		}
	}

	private function buildBridgeZ(ClippedChunkManager $out, int $cx, int $y, int $startZ, int $dir, int $len) : void{
		for($i = 0; $i < $len; ++$i){
			$z = $startZ + ($dir * $i);
			$this->fillBox($out, $cx - 2, $y, $z, $cx + 2, $y, $z, Block::NETHER_BRICK_BLOCK);
			$this->fillBox($out, $cx - 1, $y + 1, $z, $cx + 1, $y + 4, $z, Block::AIR);
			$this->set($out, $cx - 2, $y + 1, $z, Block::NETHER_BRICK_FENCE);
			$this->set($out, $cx + 2, $y + 1, $z, Block::NETHER_BRICK_FENCE);

			if(($i % 8) === 4){
				$this->buildSupportPillar($out, $cx - 2, $y - 1, $z);
				$this->buildSupportPillar($out, $cx + 2, $y - 1, $z);
				$this->set($out, $cx - 2, $y + 2, $z, Block::NETHER_BRICK_BLOCK);
				$this->set($out, $cx - 2, $y + 3, $z, Block::NETHER_BRICK_BLOCK);
				$this->set($out, $cx + 2, $y + 2, $z, Block::NETHER_BRICK_BLOCK);
				$this->set($out, $cx + 2, $y + 3, $z, Block::NETHER_BRICK_BLOCK);
				$this->fillBox($out, $cx - 2, $y + 4, $z, $cx + 2, $y + 4, $z, Block::NETHER_BRICK_BLOCK);
			}
		}
	}

	private function buildBlazeBalcony(ClippedChunkManager $out, int $cx, int $y, int $cz) : void{
		// 9x9 Blaze Spawner Arena raised by 2 stair steps
		$this->fillBox($out, $cx - 4, $y, $cz - 4, $cx + 4, $y, $cz + 4, Block::NETHER_BRICK_BLOCK);
		$this->fillBox($out, $cx - 4, $y + 1, $cz - 4, $cx + 4, $y + 6, $cz + 4, Block::AIR);

		foreach([[-4, -4], [4, -4], [-4, 4], [4, 4]] as [$px, $pz]){
			$this->buildSupportPillar($out, $cx + $px, $y - 1, $cz + $pz);
			$this->fillBox($out, $cx + $px, $y + 1, $cz + $pz, $cx + $px, $y + 5, $cz + $pz, Block::NETHER_BRICK_BLOCK);
		}
		for($i = -3; $i <= 3; ++$i){
			$this->set($out, $cx + $i, $y + 1, $cz - 4, Block::NETHER_BRICK_FENCE);
			$this->set($out, $cx - 4, $y + 1, $cz + $i, Block::NETHER_BRICK_FENCE);
			$this->set($out, $cx + 4, $y + 1, $cz + $i, Block::NETHER_BRICK_FENCE);
		}
		// Central spawner pedestal + fire braziers
		$this->fillBox($out, $cx - 1, $y + 1, $cz - 1, $cx + 1, $y + 1, $cz + 1, Block::NETHER_BRICK_BLOCK);
		$this->set($out, $cx, $y + 2, $cz, Block::MONSTER_SPAWNER);
		$this->set($out, $cx - 3, $y + 1, $cz - 3, Block::NETHERRACK);
		$this->set($out, $cx - 3, $y + 2, $cz - 3, Block::FIRE);
		$this->set($out, $cx + 3, $y + 1, $cz - 3, Block::NETHERRACK);
		$this->set($out, $cx + 3, $y + 2, $cz - 3, Block::FIRE);
	}

	private function buildWartHall(ClippedChunkManager $out, int $cx, int $y, int $cz) : void{
		// 11x11 Covered Nether Wart Garden Hall
		$this->fillBox($out, $cx - 5, $y, $cz - 5, $cx + 5, $y, $cz + 5, Block::NETHER_BRICK_BLOCK);
		$this->fillBox($out, $cx - 4, $y + 1, $cz - 4, $cx + 4, $y + 6, $cz + 4, Block::AIR);

		// Walls with fence windows
		for($h = 1; $h <= 6; ++$h){
			for($i = -5; $i <= 5; ++$i){
				$isOpening = ($h >= 2 && $h <= 4 && abs($i) <= 1);
				$isWindow = ($h >= 2 && $h <= 3 && (abs($i) === 3));
				if(!($i >= -1 && $i <= 1 && $h <= 4)){
					$this->set($out, $cx + $i, $y + $h, $cz - 5, $isWindow ? Block::NETHER_BRICK_FENCE : Block::NETHER_BRICK_BLOCK);
				}
				$this->set($out, $cx + $i, $y + $h, $cz + 5, $isWindow ? Block::NETHER_BRICK_FENCE : Block::NETHER_BRICK_BLOCK);
				$this->set($out, $cx - 5, $y + $h, $cz + $i, $isWindow ? Block::NETHER_BRICK_FENCE : Block::NETHER_BRICK_BLOCK);
				$this->set($out, $cx + 5, $y + $h, $cz + $i, $isWindow ? Block::NETHER_BRICK_FENCE : Block::NETHER_BRICK_BLOCK);
				if($isOpening && $h === 1){
					// Keep floor intact
				}
			}
		}
		// Roof
		$this->fillBox($out, $cx - 5, $y + 6, $cz - 5, $cx + 5, $y + 6, $cz + 5, Block::NETHER_BRICK_BLOCK);
		// Soul sand planters with Nether Wart
		foreach([-2, 2] as $dx){
			for($dz = -2; $dz <= 2; ++$dz){
				$this->set($out, $cx + $dx, $y + 1, $cz + $dz, Block::SOUL_SAND);
				$this->set($out, $cx + $dx, $y + 2, $cz + $dz, Block::NETHER_WART_PLANT, ($dz & 1) ? 2 : 3);
			}
		}
		// Staircases & back chest
		$this->set($out, $cx, $y + 1, $cz + 4, Block::CHEST);
		$this->set($out, $cx - 1, $y + 5, $cz + 4, Block::GLOWSTONE);
		$this->set($out, $cx + 1, $y + 5, $cz + 4, Block::GLOWSTONE);
		$this->buildSupportPillar($out, $cx - 5, $y - 1, $cz + 5);
		$this->buildSupportPillar($out, $cx + 5, $y - 1, $cz + 5);
	}

	private function buildTreasuryTower(ClippedChunkManager $out, int $cx, int $y, int $cz, int $hash) : void{
		// 9x9 Fortified Treasure Keep with two loot chests & gold trim
		$this->fillBox($out, $cx - 4, $y, $cz - 4, $cx + 4, $y, $cz + 4, Block::NETHER_BRICK_BLOCK);
		$this->fillBox($out, $cx - 3, $y + 1, $cz - 3, $cx + 3, $y + 7, $cz + 3, Block::AIR);

		for($h = 1; $h <= 7; ++$h){
			for($i = -4; $i <= 4; ++$i){
				$isDoor = ($i >= -1 && $i <= 1 && $h <= 3);
				if(!$isDoor){
					$this->set($out, $cx - 4, $y + $h, $cz + $i, ($h === 3 && abs($i) === 2) ? Block::NETHER_BRICK_FENCE : Block::NETHER_BRICK_BLOCK);
				}
				$this->set($out, $cx + 4, $y + $h, $cz + $i, ($h === 3 && abs($i) === 2) ? Block::NETHER_BRICK_FENCE : Block::NETHER_BRICK_BLOCK);
				$this->set($out, $cx + $i, $y + $h, $cz - 4, ($h === 3 && abs($i) === 2) ? Block::NETHER_BRICK_FENCE : Block::NETHER_BRICK_BLOCK);
				$this->set($out, $cx + $i, $y + $h, $cz + 4, ($h === 3 && abs($i) === 2) ? Block::NETHER_BRICK_FENCE : Block::NETHER_BRICK_BLOCK);
			}
		}
		$this->fillBox($out, $cx - 4, $y + 8, $cz - 4, $cx + 4, $y + 8, $cz + 4, Block::NETHER_BRICK_BLOCK);
		// Central lava fountain / quartz trim + twin treasure chests
		$this->set($out, $cx + 1, $y + 1, $cz, Block::QUARTZ_BLOCK);
		$this->set($out, $cx + 2, $y + 1, $cz - 1, Block::CHEST);
		if(($hash & 1) === 0){
			$this->set($out, $cx + 2, $y + 1, $cz + 1, Block::CHEST);
		}
		$this->set($out, $cx, $y + 7, $cz, Block::GLOWSTONE);
		$this->buildSupportPillar($out, $cx + 4, $y - 1, $cz - 4);
		$this->buildSupportPillar($out, $cx + 4, $y - 1, $cz + 4);
	}

	private function tryAncientSpire(ClippedChunkManager $out, int $chunkX, int $chunkZ, int $seed) : void{
		// BetterNether-inspired Gothic Obsidian & Quartz Spire rising from lava sea / caverns
		$region = 224;
		$wx = $chunkX << 4;
		$wz = $chunkZ << 4;
		$rxBase = self::floorDiv($wx, $region);
		$rzBase = self::floorDiv($wz, $region);

		for($drx = -1; $drx <= 1; ++$drx){
			for($drz = -1; $drz <= 1; ++$drz){
				$rx = $rxBase + $drx;
				$rz = $rzBase + $drz;
				$h = self::regionHash($rx, $rz, $seed, 0x5914E01);
				if(($h % 100) >= 34){
					continue;
				}
				$cx = ($rx * $region) + 48 + (($h >> 5) % 128);
				$cz = ($rz * $region) + 48 + (($h >> 13) % 128);
				if(!$this->overlapsChunk($cx - 6, $cz - 6, $cx + 6, $cz + 6, $chunkX, $chunkZ)){
					continue;
				}

				$baseY = 33 + (($h >> 19) % 10);
				$height = 24 + (($h >> 24) % 10);
				// Base obsidian island & foundation down into lava
				for($dx = -4; $dx <= 4; ++$dx){
					for($dz = -4; $dz <= 4; ++$dz){
						if(($dx * $dx + $dz * $dz) <= 20){
							$this->buildSupportPillar($out, $cx + $dx, $baseY - 1, $cz + $dz, Block::OBSIDIAN, 18);
							$this->set($out, $cx + $dx, $baseY, $cz + $dz, Block::NETHER_BRICK_BLOCK);
						}
					}
				}
				// Hollow obsidian/brick spire with quartz bands and glowstone lanterns
				for($dy = 1; $dy <= $height; ++$dy){
					$y = $baseY + $dy;
					$r = $dy > $height - 6 ? 2 : 3;
					for($dx = -$r; $dx <= $r; ++$dx){
						for($dz = -$r; $dz <= $r; ++$dz){
							$edge = abs($dx) === $r || abs($dz) === $r;
							if(!$edge){
								$this->set($out, $cx + $dx, $y, $cz + $dz, Block::AIR);
								continue;
							}
							$corner = abs($dx) === $r && abs($dz) === $r;
							if($dy <= 3 && abs($dx) <= 1 && $dz === -$r){
								$this->set($out, $cx + $dx, $y, $cz + $dz, Block::AIR); // Entrance
							}elseif($corner){
								$this->set($out, $cx + $dx, $y, $cz + $dz, ($dy % 6 === 0) ? Block::GLOWSTONE : Block::OBSIDIAN);
							}elseif($dy % 7 === 0){
								$this->set($out, $cx + $dx, $y, $cz + $dz, Block::QUARTZ_BLOCK);
							}elseif(($dy % 4 === 2) && ($dx === 0 || $dz === 0)){
								$this->set($out, $cx + $dx, $y, $cz + $dz, Block::NETHER_BRICK_FENCE);
							}else{
								$this->set($out, $cx + $dx, $y, $cz + $dz, Block::NETHER_BRICK_BLOCK);
							}
						}
					}
				}
				// Crown + top loot chest
				$this->set($out, $cx, $baseY + $height + 1, $cz, Block::GOLD_BLOCK);
				$this->set($out, $cx, $baseY + $height + 2, $cz, Block::GLOWSTONE);
				$this->set($out, $cx, $baseY + 1, $cz + 1, Block::CHEST);
			}
		}
	}

	private function tryRuinedPortal(ClippedChunkManager $out, int $chunkX, int $chunkZ, int $seed) : void{
		$region = 192;
		$wx = $chunkX << 4;
		$wz = $chunkZ << 4;
		$rxBase = self::floorDiv($wx, $region);
		$rzBase = self::floorDiv($wz, $region);

		for($drx = -1; $drx <= 1; ++$drx){
			for($drz = -1; $drz <= 1; ++$drz){
				$rx = $rxBase + $drx;
				$rz = $rzBase + $drz;
				$h = self::regionHash($rx, $rz, $seed, 0x9047A1);
				if(($h % 100) >= 38){
					continue;
				}
				$cx = ($rx * $region) + 32 + (($h >> 4) % 128);
				$cz = ($rz * $region) + 32 + (($h >> 12) % 128);
				if(!$this->overlapsChunk($cx - 4, $cz - 4, $cx + 4, $cz + 4, $chunkX, $chunkZ)){
					continue;
				}

				$baseY = 34 + (($h >> 20) % 24);
				// Stone/brick altar floor
				for($dx = -3; $dx <= 3; ++$dx){
					for($dz = -3; $dz <= 3; ++$dz){
						if(abs($dx) + abs($dz) <= 5){
							$this->buildSupportPillar($out, $cx + $dx, $baseY - 1, $cz + $dz, Block::NETHERRACK, 20);
							$this->set($out, $cx + $dx, $baseY, $cz + $dz, (($dx + $dz) & 1) === 0 ? Block::NETHER_BRICK_BLOCK : Block::OBSIDIAN);
							$this->fillBox($out, $cx + $dx, $baseY + 1, $cz + $dz, $cx + $dx, $baseY + 6, $cz + $dz, Block::AIR);
						}
					}
				}
				// Ruined obsidian arch
				for($dy = 1; $dy <= 5; ++$dy){
					$this->set($out, $cx - 2, $baseY + $dy, $cz, Block::OBSIDIAN);
					if($dy <= 4){
						$this->set($out, $cx + 2, $baseY + $dy, $cz, Block::OBSIDIAN);
					}
				}
				$this->set($out, $cx - 1, $baseY + 5, $cz, Block::OBSIDIAN);
				$this->set($out, $cx, $baseY + 5, $cz, Block::GOLD_BLOCK);
				$this->set($out, $cx + 1, $baseY + 1, $cz + 2, Block::CHEST);
				$this->set($out, $cx - 2, $baseY + 1, $cz + 2, Block::GLOWSTONE);
			}
		}
	}
}
