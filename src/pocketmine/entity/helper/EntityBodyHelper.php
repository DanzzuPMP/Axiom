<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\entity\helper;

use pocketmine\entity\Mob;

class EntityBodyHelper{

	protected $entity;
	protected $rotationTickCounter = 0;
	protected $prevRenderYawHead = 0.0;

	public function __construct(Mob $mob){
		$this->entity = $mob;
	}

	public function onUpdate() : void{
		if($this->entity->getMotion()->lengthSquared() > 0.0025){
			$this->entity->yawOffset = $this->entity->yaw;
			$this->entity->headYaw = $this->computeAngleWithBound($this->entity->yawOffset, $this->entity->headYaw ?? 0.0, 75);
			$this->prevRenderYawHead = $this->entity->headYaw ?? 0.0;
			$this->rotationTickCounter = 0;
		}else{
			$f = 75;

			if(abs(($this->entity->headYaw ?? 0.0) - $this->prevRenderYawHead) > 15){
				$this->rotationTickCounter = 0;
				$this->prevRenderYawHead = $this->entity->headYaw ?? 0.0;
			}else{
				$this->rotationTickCounter++;

				if($this->rotationTickCounter > 10){
					$f = max(1 - ($this->rotationTickCounter - 10) / 10, 0) * 75;
				}
			}

			$headYaw = $this->entity->headYaw ?? $this->entity->yaw;
			$this->entity->yawOffset = $this->computeAngleWithBound($headYaw, $this->entity->yawOffset, $f);
			$this->entity->yaw = $this->entity->yawOffset;
		}
	}

	private function computeAngleWithBound(float $angle1, float $angle2, float $angleMax) : float{
		$f = EntityLookHelper::wrapAngleTo180($angle1 - $angle2);

		if($f < -$angleMax){
			$f = -$angleMax;
		}

		if($f >= $angleMax){
			$f = $angleMax;
		}

		return $angle1 - $f;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
