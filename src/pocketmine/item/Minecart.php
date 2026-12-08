<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\item;

use pocketmine\block\BaseRail;
use pocketmine\block\Block;
use pocketmine\block\Rail;
use pocketmine\entity\Entity;
use pocketmine\entity\vehicle\Minecart as MinecartEntity;
use pocketmine\math\Vector3;
use pocketmine\Player;

class Minecart extends Item{
	public function __construct(int $meta = 0){
		parent::__construct(self::MINECART, $meta, "Minecart");
	}

	public function getMaxStackSize() : int{
		return 1;
	}

	public function onActivate(Player $player, Block $blockReplace, Block $blockClicked, int $face, Vector3 $clickVector) : bool{
		$rail = null;
		if($blockClicked instanceof BaseRail){
			$rail = $blockClicked;
		}elseif($blockReplace instanceof BaseRail){
			$rail = $blockReplace;
		}
		if($rail === null){
			return false;
		}

		$meta = $rail instanceof Rail ? ($rail->getDamage() & 0x0f) : ($rail->getDamage() & 0x07);
		$yOffset = ($meta >= BaseRail::ASCENDING_EAST && $meta <= BaseRail::ASCENDING_SOUTH) ? 0.5625 : 0.0625;

		$minecart = Entity::createEntity("Minecart", $player->getLevelNonNull(), Entity::createBaseNBT($rail->add(0.5, $yOffset, 0.5)));
		if(!$minecart instanceof MinecartEntity){
			return false;
		}

		$minecart->spawnToAll();
		if(!$player->isCreative()){
			$this->pop();
		}

		return true;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
