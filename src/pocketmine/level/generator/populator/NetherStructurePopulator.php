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
use function count;
use function floor;
use function max;
use function min;

/**
 * Generates authentic vanilla-style Nether structures using Mojang spacing rules:
 * - Nether Complexes (spacing=27 chunks / 432 blocks, salt=30084232):
 *   Nether Fortresses (bridges, blaze spawner balconies, nether wart halls, treasure rooms)
 *   & Bastion Remnants (real Mojang .nbt templates at y=33)
 * - Nether Fossils (spacing=2 chunks / 32 blocks, salt=14357921): real Mojang fossil_1..14.nbt in Soul Sand areas
 * - Ruined Portals (spacing=32 chunks, salt=34222645): real Mojang ruined_portal/*.nbt converted to Nether palette
 */
class NetherStructurePopulator extends Populator{

	private const COMPLEX_REGION_BLOCKS = 432; // 27 chunks * 16 (vanilla nether_complexes)
	private const COMPLEX_SALT = 30084232;

	private const BASTION_PIECES = [
		["entrance", 0],
		["entrance_base", 0],
		["lava_basin", 0],
		["entrance_0", 0],
		["wall_base", 0],
	];

	private static function floorDiv(int $a, int $b) : int{
		return (int) floor($a / $b);
	}

	private static function regionHash(int $rx, int $rz, int $seed, int $salt) : int{
		$h = (($rx * 374761393) + ($rz * 668265263) + ($seed & 0xffffffff) + ($salt * 2654435761)) & 0x7fffffff;
		$h = (($h ^ ($h >> 13)) * 1274126177) & 0x7fffffff;
		return ($h ^ ($h >> 16)) & 0x7fffffff;
	}

	public function populate(ChunkManager $level, int $chunkX, int $chunkZ, Random $random) : void{
		$seed = $random->getSeed();
		$out = new ClippedChunkManager($level, $chunkX, $chunkZ);

		$this->tryNetherComplex($out, $chunkX, $chunkZ, $seed);
		$this->tryNetherFossil($out, $level, $chunkX, $chunkZ, $seed);
		$this->tryRuinedPortal($out, $chunkX, $chunkZ, $seed);
	}

	private function overlapsChunk(int $minX, int $minZ, int $maxX, int $maxZ, int $chunkX, int $chunkZ) : bool{
		$cx0 = $chunkX << 4;
		$cz0 = $chunkZ << 4;
		return !($maxX < $cx0 || $minX > ($cx0 + 15) || $maxZ < $cz0 || $minZ > ($cz0 + 15));
	}

	private function set(ClippedChunkManager $out, int $x, int $y, int $z, int $id, int $meta = 0) : void{
		if($y <= 1 || $y >= 125 || !$out->contains($x, $z)){
			return;
		}
		$out->setBlockIdAt($x, $y, $z, $id);
		$out->setBlockDataAt($x, $y, $z, $meta);
	}

	private function fillBox(ClippedChunkManager $out, int $x1, int $y1, int $z1, int $x2, int $y2, int $z2, int $id, int $meta = 0) : void{
		$minX = min($x1, $x2);
		$maxX = max($x1, $x2);
		$minY = max(2, min($y1, $y2));
		$maxY = min(124, max($y1, $y2));
		$minZ = min($z1, $z2);
		$maxZ = max($z1, $z2);
		for($x = $minX; $x <= $maxX; ++$x){
			if(!$out->contains($x, $minZ) && $minZ === $maxZ){
				continue;
			}
			for($z = $minZ; $z <= $maxZ; ++$z){
				if(!$out->contains($x, $z)){
					continue;
				}
				for($y = $minY; $y <= $maxY; ++$y){
					$out->setBlockIdAt($x, $y, $z, $id);
					$out->setBlockDataAt($x, $y, $z, $meta);
				}
			}
		}
	}

	private function buildSupportPillar(ClippedChunkManager $out, int $x, int $topY, int $z, int $id = Block::NETHER_BRICK_BLOCK, int $maxDrop = 28) : void{
		if(!$out->contains($x, $z)){
			return;
		}
		for($dy = 0; $dy < $maxDrop; ++$dy){
			$y = $topY - $dy;
			if($y <= 2){
				break;
			}
			$cur = $out->getBlockIdAt($x, $y, $z);
			if($cur !== Block::AIR && $cur !== Block::STILL_LAVA && $cur !== Block::LAVA){
				break;
			}
			$out->setBlockIdAt($x, $y, $z, $id);
			$out->setBlockDataAt($x, $y, $z, 0);
		}
	}

	private function tryNetherComplex(ClippedChunkManager $out, int $chunkX, int $chunkZ, int $seed) : void{
		$wx = $chunkX << 4;
		$wz = $chunkZ << 4;
		$rxBase = self::floorDiv($wx, self::COMPLEX_REGION_BLOCKS);
		$rzBase = self::floorDiv($wz, self::COMPLEX_REGION_BLOCKS);

		for($drx = -1; $drx <= 1; ++$drx){
			for($drz = -1; $drz <= 1; ++$drz){
				$rx = $rxBase + $drx;
				$rz = $rzBase + $drz;
				$h = self::regionHash($rx, $rz, $seed, self::COMPLEX_SALT);

				// Vanilla separation = 4 chunks (64 blocks inside 27-chunk region)
				$cx = ($rx * self::COMPLEX_REGION_BLOCKS) + 64 + (($h >> 4) % (self::COMPLEX_REGION_BLOCKS - 128));
				$cz = ($rz * self::COMPLEX_REGION_BLOCKS) + 64 + (($h >> 12) % (self::COMPLEX_REGION_BLOCKS - 128));

				// Classic vanilla Nether Fortress (avoid giant blocky Bastion air-carves on fast3D terrain)
				if(($h % 100) < 62){
					$this->buildFortress($out, $chunkX, $chunkZ, $cx, $cz, $h);
				}
			}
		}
	}

	private function buildBastion(ClippedChunkManager $out, int $chunkX, int $chunkZ, int $cx, int $cz, int $hash) : void{
		if(!$this->overlapsChunk($cx - 28, $cz - 28, $cx + 28, $cz + 28, $chunkX, $chunkZ)){
			return;
		}
		// Vanilla Bastion start_height = 33
		$baseY = 33;
		$rot = ($hash >> 6) & 3;
		$mainIdx = ($hash >> 10) % count(self::BASTION_PIECES);
		$mainName = self::BASTION_PIECES[$mainIdx][0];
		$tplPath = "bastion/" . $mainName;

		$size = VanillaNbtStructure::getRotatedSize($tplPath, $rot);
		if($size !== null){
			$ox = $cx - (int) ($size[0] / 2);
			$oz = $cz - (int) ($size[2] / 2);
			VanillaNbtStructure::place($out, $tplPath, $ox, $baseY, $oz, $rot, true, $hash);

			// Add adjacent courtyard center / bridge wing when placing smaller Bastion unit
			if($mainName === "wall_base" || $mainName === "entrance_0"){
				VanillaNbtStructure::place($out, "bastion/center_0", $ox + $size[0] + 1, $baseY, $oz + 2, ($rot + 1) & 3, true, $hash >> 3);
			}
		}
	}

	private function buildFortress(ClippedChunkManager $out, int $chunkX, int $chunkZ, int $cx, int $cz, int $hash) : void{
		if(!$this->overlapsChunk($cx - 32, $cz - 32, $cx + 32, $cz + 32, $chunkX, $chunkZ)){
			return;
		}
		$y = 50 + (($hash >> 18) % 10);

		// Central 7x7 four-way Fortress bridge crossing
		$this->fillBox($out, $cx - 3, $y, $cz - 3, $cx + 3, $y, $cz + 3, Block::NETHER_BRICK_BLOCK);
		$this->fillBox($out, $cx - 3, $y + 1, $cz - 3, $cx + 3, $y + 5, $cz + 3, Block::AIR);
		foreach([[-3, -3], [3, -3], [-3, 3], [3, 3]] as [$px, $pz]){
			$this->buildSupportPillar($out, $cx + $px, $y - 1, $cz + $pz);
		}

		// Bridges + rooms
		$this->buildBridgeArmX($out, $cx + 4, $y, $cz, 1, 20);
		$this->buildBridgeArmX($out, $cx - 4, $y, $cz, -1, 18);
		$this->buildBridgeArmZ($out, $cx, $y, $cz + 4, 1, 18);
		$this->buildBridgeArmZ($out, $cx, $y, $cz - 4, -1, 16);

		$this->buildBlazeBalcony($out, $cx + 26, $y + 1, $cz);
		$this->buildWartHall($out, $cx, $y, $cz + 24);
		$this->buildTreasuryTower($out, $cx - 24, $y, $cz, $hash);
	}

	private function buildBridgeArmX(ClippedChunkManager $out, int $startX, int $y, int $cz, int $dir, int $len) : void{
		for($i = 0; $i < $len; ++$i){
			$x = $startX + ($dir * $i);
			$this->fillBox($out, $x, $y, $cz - 2, $x, $y, $cz + 2, Block::NETHER_BRICK_BLOCK);
			$this->fillBox($out, $x, $y + 1, $cz - 1, $x, $y + 4, $cz + 1, Block::AIR);
			$this->set($out, $x, $y + 1, $cz - 2, Block::NETHER_BRICK_FENCE);
			$this->set($out, $x, $y + 1, $cz + 2, Block::NETHER_BRICK_FENCE);

			if(($i % 8) === 4){
				$this->buildSupportPillar($out, $x, $y - 1, $cz - 2);
				$this->buildSupportPillar($out, $x, $y - 1, $cz + 2);
				$this->set($out, $x, $y + 2, $cz - 2, Block::NETHER_BRICK_BLOCK);
				$this->set($out, $x, $y + 3, $cz - 2, Block::NETHER_BRICK_BLOCK);
				$this->set($out, $x, $y + 2, $cz + 2, Block::NETHER_BRICK_BLOCK);
				$this->set($out, $x, $y + 3, $cz + 2, Block::NETHER_BRICK_BLOCK);
				$this->fillBox($out, $x, $y + 4, $cz - 2, $x, $y + 4, $cz + 2, Block::NETHER_BRICK_BLOCK);
			}
		}
	}

	private function buildBridgeArmZ(ClippedChunkManager $out, int $cx, int $y, int $startZ, int $dir, int $len) : void{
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
		$this->fillBox($out, $cx - 1, $y + 1, $cz - 1, $cx + 1, $y + 1, $cz + 1, Block::NETHER_BRICK_BLOCK);
		$this->set($out, $cx, $y + 2, $cz, Block::MONSTER_SPAWNER);
	}

	private function buildWartHall(ClippedChunkManager $out, int $cx, int $y, int $cz) : void{
		$this->fillBox($out, $cx - 5, $y, $cz - 5, $cx + 5, $y, $cz + 5, Block::NETHER_BRICK_BLOCK);
		$this->fillBox($out, $cx - 4, $y + 1, $cz - 4, $cx + 4, $y + 6, $cz + 4, Block::AIR);

		for($h = 1; $h <= 6; ++$h){
			for($i = -5; $i <= 5; ++$i){
				$isWindow = ($h >= 2 && $h <= 3 && abs($i) === 3);
				if(!($i >= -1 && $i <= 1 && $h <= 4)){
					$this->set($out, $cx + $i, $y + $h, $cz - 5, $isWindow ? Block::NETHER_BRICK_FENCE : Block::NETHER_BRICK_BLOCK);
				}
				$this->set($out, $cx + $i, $y + $h, $cz + 5, $isWindow ? Block::NETHER_BRICK_FENCE : Block::NETHER_BRICK_BLOCK);
				$this->set($out, $cx - 5, $y + $h, $cz + $i, $isWindow ? Block::NETHER_BRICK_FENCE : Block::NETHER_BRICK_BLOCK);
				$this->set($out, $cx + 5, $y + $h, $cz + $i, $isWindow ? Block::NETHER_BRICK_FENCE : Block::NETHER_BRICK_BLOCK);
			}
		}
		$this->fillBox($out, $cx - 5, $y + 6, $cz - 5, $cx + 5, $y + 6, $cz + 5, Block::NETHER_BRICK_BLOCK);
		foreach([-2, 2] as $dx){
			for($dz = -2; $dz <= 2; ++$dz){
				$this->set($out, $cx + $dx, $y + 1, $cz + $dz, Block::SOUL_SAND);
				$this->set($out, $cx + $dx, $y + 2, $cz + $dz, Block::NETHER_WART_PLANT, ($dz & 1) ? 2 : 3);
			}
		}
		$this->set($out, $cx, $y + 1, $cz + 4, Block::CHEST);
		$this->buildSupportPillar($out, $cx - 5, $y - 1, $cz + 5);
		$this->buildSupportPillar($out, $cx + 5, $y - 1, $cz + 5);
	}

	private function buildTreasuryTower(ClippedChunkManager $out, int $cx, int $y, int $cz, int $hash) : void{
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
		$this->set($out, $cx + 2, $y + 1, $cz - 1, Block::CHEST);
		if(($hash & 1) === 0){
			$this->set($out, $cx + 2, $y + 1, $cz + 1, Block::CHEST);
		}
		$this->buildSupportPillar($out, $cx + 4, $y - 1, $cz - 4);
		$this->buildSupportPillar($out, $cx + 4, $y - 1, $cz + 4);
	}

	private function tryNetherFossil(ClippedChunkManager $out, ChunkManager $level, int $chunkX, int $chunkZ, int $seed) : void{
		// Vanilla nether_fossils: spacing=2 chunks (32 blocks), salt=14357921
		$region = 32;
		$wx = $chunkX << 4;
		$wz = $chunkZ << 4;
		$rx = self::floorDiv($wx, $region);
		$rz = self::floorDiv($wz, $region);
		$h = self::regionHash($rx, $rz, $seed, 14357921);
		if(($h % 100) >= 22){
			return;
		}
		$fx = ($rx * $region) + 8 + (($h >> 3) % 16);
		$fz = ($rz * $region) + 8 + (($h >> 9) % 16);
		if(!$this->overlapsChunk($fx, $fz, $fx + 7, $fz + 7, $chunkX, $chunkZ)){
			return;
		}

		// Find open Soul Sand surface from the surrounding 3x3 chunk window so outer chunks never slice the fossil
		$baseY = -1;
		for($y = 33; $y <= 78; ++$y){
			if(
				$level->getBlockIdAt($fx, $y, $fz) === Block::SOUL_SAND &&
				$level->getBlockIdAt($fx, $y + 1, $fz) === Block::AIR &&
				$level->getBlockIdAt($fx, $y + 4, $fz) === Block::AIR
			){
				$baseY = $y;
				break;
			}
		}
		if($baseY < 0){
			return;
		}
		$idx = 1 + (($h >> 14) % 14);
		VanillaNbtStructure::place($out, "nether_fossils/fossil_" . $idx, $fx, $baseY, $fz, ($h >> 19) & 3, false, $h);
	}

	private function tryRuinedPortal(ClippedChunkManager $out, int $chunkX, int $chunkZ, int $seed) : void{
		// Real Mojang ruined_portal templates with Nether block filter
		$region = 384; // 24 chunks
		$wx = $chunkX << 4;
		$wz = $chunkZ << 4;
		$rxBase = self::floorDiv($wx, $region);
		$rzBase = self::floorDiv($wz, $region);

		for($drx = -1; $drx <= 1; ++$drx){
			for($drz = -1; $drz <= 1; ++$drz){
				$rx = $rxBase + $drx;
				$rz = $rzBase + $drz;
				$h = self::regionHash($rx, $rz, $seed, 34222645);
				if(($h % 100) >= 45){
					continue;
				}
				$cx = ($rx * $region) + 64 + (($h >> 4) % ($region - 128));
				$cz = ($rz * $region) + 64 + (($h >> 12) % ($region - 128));
				if(!$this->overlapsChunk($cx - 6, $cz - 6, $cx + 12, $cz + 12, $chunkX, $chunkZ)){
					continue;
				}

				$idx = 1 + (($h >> 16) % 10);
				$rot = ($h >> 20) & 3;
				$baseY = 33 + (($h >> 22) % 20);
				VanillaNbtStructure::place(
					$out,
					"ruined_portal/portal_" . $idx,
					$cx - 4,
					$baseY,
					$cz - 4,
					$rot,
					false,
					$h,
					false,
					static function(int $id, int $meta) : ?array{
						if($id === Block::STONEBRICK || $id === Block::COBBLESTONE || $id === Block::MOSSY_COBBLESTONE){
							return [Block::NETHER_BRICK_BLOCK, 0];
						}
						if($id === Block::STONE_BRICK_STAIRS || $id === Block::COBBLESTONE_STAIRS){
							return [Block::NETHER_BRICK_STAIRS, $meta];
						}
						if($id === Block::GRASS || $id === Block::DIRT){
							return [Block::NETHERRACK, 0];
						}
						return [$id, $meta];
					}
				);
			}
		}
	}
}
