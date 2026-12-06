<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\item;

use pocketmine\block\Block;
use pocketmine\block\BlockFactory;
use pocketmine\block\BlockIds;
use pocketmine\block\Portal;
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\protocol\LevelSoundEventPacket;
use pocketmine\Player;
use function assert;
use function min;

class FlintSteel extends Tool{
	private $temporalVector = null;

	public function __construct(int $meta = 0){
		parent::__construct(self::FLINT_STEEL, $meta, "Flint and Steel");
		if($this->temporalVector === null){
			$this->temporalVector = new Vector3(0, 0, 0);
		}
	}

	public function onActivate(Player $player, Block $blockReplace, Block $blockClicked, int $face, Vector3 $clickVector) : bool{
		$level = $player->getLevelNonNull();
		assert($level !== null);

		if($blockClicked->getId() === BlockIds::OBSIDIAN and $player->getServer()->netherEnabled){
			$candidates = [$blockReplace];
			foreach([
				[0, 1, 0], [0, -1, 0],
				[1, 0, 0], [-1, 0, 0],
				[0, 0, 1], [0, 0, -1]
			] as [$ox, $oy, $oz]){
				$candidates[] = $blockClicked->add($ox, $oy, $oz);
			}
			foreach($candidates as $seedPos){
				$id = $level->getBlockIdAt((int) $seedPos->x, (int) $seedPos->y, (int) $seedPos->z);
				if($id === BlockIds::AIR || $id === BlockIds::FIRE){
					if($this->tryIgniteNetherPortal($level, (int) $seedPos->x, (int) $seedPos->y, (int) $seedPos->z)){
						$level->broadcastLevelSoundEvent($seedPos->add(0.5, 0.5, 0.5), LevelSoundEventPacket::SOUND_IGNITE);
						if($player->isSurvival()){
							$this->applyDamage(1);
							$player->getInventory()->setItemInHand($this);
						}
						return true;
					}
				}
			}
		}

		if($blockReplace->getId() === self::AIR){
			$level->setBlock($blockReplace, BlockFactory::get(Block::FIRE), true);
			$level->broadcastLevelSoundEvent($blockReplace->add(0.5, 0.5, 0.5), LevelSoundEventPacket::SOUND_IGNITE);

			if($player->isSurvival()){
				$this->applyDamage(1);
				$player->getInventory()->setItemInHand($this);
			}

			return true;
		}

		return false;
	}

	private function tryIgniteNetherPortal(\pocketmine\level\Level $level, int $sx, int $sy, int $sz) : bool{
		// Walk down up to 21 air/fire blocks to find the obsidian floor
		$floorY = $sy;
		for($steps = 0; $steps < 22 && $floorY > 1; ++$steps){
			$below = $level->getBlockIdAt($sx, $floorY - 1, $sz);
			if($below === BlockIds::OBSIDIAN){
				break;
			}
			if($below !== BlockIds::AIR && $below !== BlockIds::FIRE){
				return false;
			}
			--$floorY;
		}
		if($level->getBlockIdAt($sx, $floorY - 1, $sz) !== BlockIds::OBSIDIAN){
			return false;
		}

		// Try X-aligned frame (meta = 1) then Z-aligned frame (meta = 2)
		foreach([true, false] as $xAligned){
			if($this->ignitePlane($level, $sx, $floorY, $sz, $xAligned)){
				return true;
			}
		}
		return false;
	}

	private function ignitePlane(\pocketmine\level\Level $level, int $sx, int $floorY, int $sz, bool $xAligned) : bool{
		$dx = $xAligned ? 1 : 0;
		$dz = $xAligned ? 0 : 1;

		$minOff = 0;
		while($minOff > -21){
			$nx = $sx + ($minOff - 1) * $dx;
			$nz = $sz + ($minOff - 1) * $dz;
			$id = $level->getBlockIdAt($nx, $floorY, $nz);
			if($id === BlockIds::OBSIDIAN){
				break;
			}
			if($id !== BlockIds::AIR && $id !== BlockIds::FIRE){
				return false;
			}
			--$minOff;
		}
		if($level->getBlockIdAt($sx + ($minOff - 1) * $dx, $floorY, $sz + ($minOff - 1) * $dz) !== BlockIds::OBSIDIAN){
			return false;
		}

		$maxOff = 0;
		while($maxOff < 21){
			$nx = $sx + ($maxOff + 1) * $dx;
			$nz = $sz + ($maxOff + 1) * $dz;
			$id = $level->getBlockIdAt($nx, $floorY, $nz);
			if($id === BlockIds::OBSIDIAN){
				break;
			}
			if($id !== BlockIds::AIR && $id !== BlockIds::FIRE){
				return false;
			}
			++$maxOff;
		}
		if($level->getBlockIdAt($sx + ($maxOff + 1) * $dx, $floorY, $sz + ($maxOff + 1) * $dz) !== BlockIds::OBSIDIAN){
			return false;
		}

		$width = ($maxOff - $minOff) + 1;
		if($width < 2 || $width > 21){
			return false;
		}

		// Measure interior height cleanly up to 21 blocks
		$height = 0;
		while($height < 21){
			$cy = $floorY + $height;
			$topReached = false;
			for($o = $minOff; $o <= $maxOff; ++$o){
				$id = $level->getBlockIdAt($sx + $o * $dx, $cy, $sz + $o * $dz);
				if($o === $minOff && $id === BlockIds::OBSIDIAN){
					$topReached = true;
					break;
				}
				if($id !== BlockIds::AIR && $id !== BlockIds::FIRE){
					return false;
				}
			}
			if($topReached){
				break;
			}
			++$height;
		}
		if($height < 3 || $height > 21){
			return false;
		}

		// Verify top bar, bottom bar, and both vertical obsidian pillars
		for($o = $minOff; $o <= $maxOff; ++$o){
			if($level->getBlockIdAt($sx + $o * $dx, $floorY - 1, $sz + $o * $dz) !== BlockIds::OBSIDIAN){
				return false;
			}
			if($level->getBlockIdAt($sx + $o * $dx, $floorY + $height, $sz + $o * $dz) !== BlockIds::OBSIDIAN){
				return false;
			}
		}
		for($dy = 0; $dy < $height; ++$dy){
			if($level->getBlockIdAt($sx + ($minOff - 1) * $dx, $floorY + $dy, $sz + ($minOff - 1) * $dz) !== BlockIds::OBSIDIAN){
				return false;
			}
			if($level->getBlockIdAt($sx + ($maxOff + 1) * $dx, $floorY + $dy, $sz + ($maxOff + 1) * $dz) !== BlockIds::OBSIDIAN){
				return false;
			}
		}

		$portalMeta = $xAligned ? 1 : 2;
		for($o = $minOff; $o <= $maxOff; ++$o){
			for($dy = 0; $dy < $height; ++$dy){
				$level->setBlock($this->temporalVector->setComponents($sx + $o * $dx, $floorY + $dy, $sz + $o * $dz), new Portal($portalMeta), true, false);
			}
		}
		return true;
	}

	public function getMaxDurability() : int{
		return 65;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
