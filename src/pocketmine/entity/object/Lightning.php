<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types = 1);

namespace pocketmine\entity\object;

use pocketmine\block\Liquid;
use pocketmine\entity\{Entity, Living};
use pocketmine\entity\hostile\Creeper;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\item\Item;
use pocketmine\math\AxisAlignedBB;
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\protocol\PlaySoundPacket;

class Lightning extends Entity{
	public const NETWORK_ID = self::LIGHTNING_BOLT;

	public $width = 0.3;
	public $height = 1.8;

	protected $age = 0;

	public $doneDamage = false;

	public function onUpdate(int $currentTick): bool{
		if(!$this->doneDamage){
			$this->doneDamage = true;
			if($this->getLevelNonNull()->getServer()->lightningFire){
				$fire = Item::get(Item::FIRE)->getBlock();
				$oldBlock = $this->getLevelNonNull()->getBlock($this);
				if($oldBlock instanceof Liquid){

				}elseif($oldBlock->isSolid()){
					$v3 = new Vector3($this->x, $this->y + 1, $this->z);
				}else{
					$v3 = new Vector3($this->x, $this->y, $this->z);
				}

				$fire->setDamage(11); 

				if(isset($v3)) $this->getLevelNonNull()->setBlock($v3, $fire);

				foreach($this->level->getNearbyEntities($this->growAxis($this->boundingBox, 6, 6, 6), $this) as $entity){
					if($entity instanceof Living){
						$distance = $this->distance($entity);

						$distance = ($distance > 0 ? $distance : 1);

						$k = 5;
						$damage = $k / $distance;

						$ev = new EntityDamageByEntityEvent($this, $entity, 16, $damage); 
						$entity->attack($ev);
						$entity->setOnFire(mt_rand(3, 8));
					}

					if($entity instanceof Creeper){
						$entity->setPowered(true);
					}
				}
			}
			$spk = new PlaySoundPacket();
			$spk->soundName = "ambient.weather.lightning.impact";
			$spk->x = $this->getX();
			$spk->y = $this->getY();
			$spk->z = $this->getZ();
			$spk->volume = 500;
			$spk->pitch = 1;

			foreach($this->level->getPlayers() as $p){
				$p->sendDataPacket(clone $spk);
			}
		}
		if($this->age > 6 * 20){
			$this->flagForDespawn();
		}
		$this->age++;

		return parent::onUpdate($currentTick);
	}

	private function growAxis(AxisAlignedBB $axis, $x, $y, $z){
		return new AxisAlignedBB($axis->minX - $x, $axis->minY - $y, $axis->minZ - $z, $axis->maxX + $x, $axis->maxY + $y, $axis->maxZ + $z);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
