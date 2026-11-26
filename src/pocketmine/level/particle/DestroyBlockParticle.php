<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\level\particle;

use pocketmine\block\Block;
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\protocol\LevelEventPacket;

class DestroyBlockParticle extends Particle{

	protected $data;

	public function __construct(Vector3 $pos, Block $b){
		parent::__construct($pos->x, $pos->y, $pos->z);
		$this->data = ($b->getId() << Block::INTERNAL_METADATA_BITS) | $b->getDamage();
	}

	public function encode(){
		$pk = new LevelEventPacket;
		$pk->evid = LevelEventPacket::EVENT_PARTICLE_DESTROY;
		$pk->position = $this->asVector3();
		$pk->data = $this->data;

		return $pk;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
