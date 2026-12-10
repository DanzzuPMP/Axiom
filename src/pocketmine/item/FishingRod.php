<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\item;

use pocketmine\block\Block;
use pocketmine\entity\Entity;
use pocketmine\entity\projectile\FishingHook;
use pocketmine\event\player\PlayerFishEvent;
use pocketmine\math\Vector3;
use pocketmine\Player;

class FishingRod extends Tool{
	public function __construct(int $meta = 0){
		parent::__construct(self::FISHING_ROD, $meta, "Fishing Rod");
	}

	public function getEnchantability() : int{
		return 1;
	}

	public function getMaxStackSize() : int{
		return 1;
	}

	public function getMaxDurability() : int{
		return 65;
	}

	public function onActivate(Player $player, Block $blockReplace, Block $blockClicked, int $face, Vector3 $clickVector) : bool{
		return $this->onClickAir($player, $player->getDirectionVector());
	}

	public function onClickAir(Player $player, Vector3 $directionVector) : bool{
		if($player->getFishingHook() === null){
			$hook = new FishingHook($player->level, Entity::createBaseNBT($player->add(0, $player->getEyeHeight() - 0.1, 0), $player->getDirectionVector()->multiply(0.4)), $player);
			($ev = new PlayerFishEvent($player, $hook, PlayerFishEvent::STATE_FISHING, null, null, null))->call();
			if($ev->isCancelled()){
				$hook->flagForDespawn();
			}else{
				$hook->spawnToAll();
			}
			return true;
		}else{
			$hook = $player->getFishingHook();
			$hook->handleHookRetraction();
			$this->applyDamage(1);
		}

		return true;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
