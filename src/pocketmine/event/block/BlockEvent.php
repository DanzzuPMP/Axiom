<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\event\block;

use pocketmine\block\Block;
use pocketmine\event\Event;

abstract class BlockEvent extends Event{
	protected $block;

	public function __construct(Block $block){
		$this->block = $block;
	}

	public function getBlock() : Block{
		return $this->block;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
