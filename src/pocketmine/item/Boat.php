<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\item;

use pocketmine\block\Block;
use pocketmine\block\Liquid;
use pocketmine\block\Water;
use pocketmine\entity\Entity;
use pocketmine\math\Vector3;
use pocketmine\Player;

class Boat extends Item{
	public function __construct(int $meta = 0){
		parent::__construct(self::BOAT, $meta, "Boat");
	}

	public function getFuelTime() : int{
		return 1200; 
	}

	public function getMaxStackSize() : int{
		return 1;
	}

	public function onActivate(Player $player, Block $blockReplace, Block $blockClicked, int $face, Vector3 $clickVector) : bool{
		$spawnY = $blockClicked instanceof Water
			? ($blockClicked->y + 0.85)
			: ($blockReplace instanceof Water ? ($blockReplace->y + 0.85) : ($blockReplace->y + 0.1));
		$pos = new Vector3($blockReplace->x + 0.5, $spawnY, $blockReplace->z + 0.5);
		return $this->spawnBoatAt($player, $pos);
	}

	public function onClickAir(Player $player, Vector3 $directionVector) : bool{
		$level = $player->getLevel();
		if($level === null){
			return false;
		}
		$eye = $player->add(0, $player->getEyeHeight(), 0);
		$len = $directionVector->length();
		if($len <= 0.0001){
			return false;
		}
		$step = $directionVector->divide($len)->multiply(0.2);
		$curr = clone $eye;
		for($i = 0; $i < 25; ++$i){
			$curr = $curr->add($step);
			$bx = (int) floor($curr->x);
			$by = (int) floor($curr->y);
			$bz = (int) floor($curr->z);
			if($by < 0 || $by > 255){
				break;
			}
			$block = $level->getBlockAt($bx, $by, $bz);
			if($block->getId() === Block::AIR){
				continue;
			}
			if($block instanceof Water){
				while($by < 255 && $level->getBlockAt($bx, $by + 1, $bz) instanceof Water){
					++$by;
				}
				return $this->spawnBoatAt($player, new Vector3($curr->x, $by + 0.85, $curr->z));
			}
			if(!($block instanceof Liquid)){
				return $this->spawnBoatAt($player, new Vector3($curr->x, $by + 1.0, $curr->z));
			}
		}
		return false;
	}

	private function spawnBoatAt(Player $player, Vector3 $pos) : bool{
		$nbt = Entity::createBaseNBT($pos);
		$nbt->setInt("Variant", $this->getDamage());
		$entity = Entity::createEntity("Boat", $player->getLevelNonNull(), $nbt);
		if($entity === null){
			return false;
		}
		$entity->spawnToAll();
		if(!$player->isCreative()){
			$this->pop();
		}
		return true;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
