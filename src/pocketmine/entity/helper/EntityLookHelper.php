<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\entity\helper;

use pocketmine\entity\Entity;
use pocketmine\entity\Mob;

class EntityLookHelper{

	protected $entity;
	protected $deltaLookYaw = 0.0;
	protected $deltaLookPitch = 0.0;
	protected $isLooking = false;
	protected $posX = 0;
	protected $posY = 0;
	protected $posZ = 0;

	public function __construct(Mob $mob){
		$this->entity = $mob;
	}

	public function setLookPositionWithEntity(Entity $entity, float $deltaYaw, float $deltaPitch) : void{
		$this->setLookPosition($entity->x, $entity->y + $entity->getEyeHeight(), $entity->z, $deltaYaw, $deltaPitch);
	}

	public function setLookPosition(float $x, float $y, float $z, float $deltaYaw, float $deltaPitch) : void{
		$this->posX = $x;
		$this->posY = $y;
		$this->posZ = $z;
		$this->deltaLookYaw = $deltaYaw;
		$this->deltaLookPitch = $deltaPitch;
		$this->isLooking = true;
	}

	public function onUpdate() : void{
		$headYaw = $this->entity->headYaw ?? $this->entity->yaw;
		if($this->isLooking){
			$this->isLooking = false;

			$d0 = $this->posX - $this->entity->x;
			$d1 = $this->posY - ($this->entity->y + $this->entity->getEyeHeight());
			$d2 = $this->posZ - $this->entity->z;
			$d3 = sqrt($d0 * $d0 + $d2 * $d2);
			$f = (atan2($d2, $d0) * 180 / M_PI) - 90;
			$f1 = $d3 > 0.0001 ? -(atan2($d1, $d3) * 180 / M_PI) : 0.0;
			$f1 = max(-60.0, min(60.0, $f1));

			$this->entity->pitch = max(-60.0, min(60.0, self::updateRotation($this->entity->pitch, $f1, max(1.0, (float) $this->deltaLookPitch))));
			$this->entity->headYaw = self::updateRotation($headYaw, $f, max(1.0, (float) $this->deltaLookYaw));
		}else{
			$this->entity->pitch = self::updateRotation($this->entity->pitch, 0.0, 10.0);
			$this->entity->headYaw = self::updateRotation($headYaw, $this->entity->yawOffset, 10.0);
		}
		$f2 = self::wrapAngleTo180(($this->entity->headYaw ?? $this->entity->yaw) - $this->entity->yawOffset);
		if($this->entity->getNavigator()->isBusy()){
			if($f2 < -75){
				$this->entity->headYaw = $this->entity->yawOffset - 75;
			}
			if($f2 > 75){
				$this->entity->headYaw = $this->entity->yawOffset + 75;
			}
		}
	}

	public static function updateRotation($rot, $rot2, $rot3) : float{
		$f = self::wrapAngleTo180($rot2 - $rot);
		if($f > $rot3){
			$f = $rot3;
		}
		if($f < -$rot3){
			$f = -$rot3;
		}
		return $rot + $f;
	}

	public static function wrapAngleTo180(float $angle) : float{
		$angle = fmod($angle, 360.0);
		if($angle >= 180.0){
			$angle -= 360.0;
		}
		if($angle < -180.0){
			$angle += 360.0;
		}

		return $angle;
	}

	public static function limitAngle(float $a, float $b, float $c){
		$f = self::wrapAngleTo180($b - $a);

		if($f > $c){
			$f = $c;
		}

		if($f < -$c){
			$f = -$c;
		}

		$f1 = $a + $f;

		if($f1 < 0){
			$f1 += 360;
		}elseif($f1 > 360){
			$f1 -= 360;
		}

		return $f1;
	}

	public function isLooking() : bool{
		return $this->isLooking;
	}

	public function getLookPosX() : float{
		return $this->posX;
	}

	public function getLookPosY() : float{
		return $this->posY;
	}

	public function getLookPosZ() : float{
		return $this->posZ;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
