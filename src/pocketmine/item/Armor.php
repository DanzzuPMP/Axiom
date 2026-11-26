<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\item;

use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\item\enchantment\Enchantment;
use pocketmine\item\enchantment\ProtectionEnchantment;
use pocketmine\math\Vector3;
use pocketmine\nbt\tag\IntTag;
use pocketmine\Player;
use pocketmine\utils\Binary;
use pocketmine\utils\Color;
use function lcg_value;
use function mt_rand;

abstract class Armor extends Durable{

	public const TAG_CUSTOM_COLOR = "customColor"; 

	public function getMaxStackSize() : int{
		return 1;
	}

	abstract public function getArmorSlot() : int;

	public function getCustomColor() : ?Color{
		if($this->getNamedTag()->hasTag(self::TAG_CUSTOM_COLOR, IntTag::class)){
			return Color::fromARGB(Binary::unsignInt($this->getNamedTag()->getInt(self::TAG_CUSTOM_COLOR)));
		}

		return null;
	}

	public function setCustomColor(Color $color) : void{
		$this->setNamedTagEntry(new IntTag(self::TAG_CUSTOM_COLOR, Binary::signInt($color->toARGB())));
	}

	public function clearCustomColor() : void{
		$this->removeNamedTagEntry(self::TAG_CUSTOM_COLOR);
	}

	public function getEnchantmentProtectionFactor(EntityDamageEvent $event) : int{
		$epf = 0;

		foreach($this->getEnchantments() as $enchantment){
			$type = $enchantment->getType();
			if($type instanceof ProtectionEnchantment and $type->isApplicable($event)){
				$epf += $type->getProtectionFactor($enchantment->getLevel());
			}
		}

		return $epf;
	}

	protected function getUnbreakingDamageReduction(int $amount) : int{
		if(($unbreakingLevel = $this->getEnchantmentLevel(Enchantment::UNBREAKING)) > 0){
			$negated = 0;

			$chance = 1 / ($unbreakingLevel + 1);
			for($i = 0; $i < $amount; ++$i){
				if(mt_rand(1, 100) > 60 and lcg_value() > $chance){ 
					$negated++;
				}
			}

			return $negated;
		}

		return 0;
	}

	public function onClickAir(Player $player, Vector3 $directionVector) : bool{
		$current = $player->getArmorInventory()->getItem($this->getArmorSlot());
		if($current->isNull()){
			$player->getArmorInventory()->setItem($this->getArmorSlot(), $this->pop());

			return true;
		}elseif(!$current->equals($this) and $player->getInventory()->canAddItem($current)){
			$player->getArmorInventory()->setItem($this->getArmorSlot(), $this->pop());
			$player->getInventory()->addItem($current);

			return true;
		}

		return false;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
