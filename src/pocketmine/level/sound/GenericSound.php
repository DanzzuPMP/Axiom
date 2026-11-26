<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\level\sound;

use pocketmine\math\Vector3;
use pocketmine\network\mcpe\protocol\LevelEventPacket;

class GenericSound extends Sound{

	protected $id;
	protected $pitch = 0;

	public function __construct(Vector3 $pos, int $id, float $pitch = 0){
		parent::__construct($pos->x, $pos->y, $pos->z);
		$this->id = $id;
		$this->pitch = $pitch * 1000;
	}

	public function getPitch() : float{
		return $this->pitch / 1000;
	}

	public function setPitch(float $pitch) : void{
		$this->pitch = $pitch * 1000;
	}

	public function encode(){
		$pk = new LevelEventPacket;
		$pk->evid = $this->id;
		$pk->position = $this->asVector3();
		$pk->data = (int) $this->pitch;

		return $pk;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
