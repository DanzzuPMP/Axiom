<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\event\block;

use pocketmine\block\Block;

class BlockSpreadEvent extends BlockFormEvent{
	private $source;

	public function __construct(Block $block, Block $source, Block $newState){
		parent::__construct($block, $newState);
		$this->source = $source;
	}

	public function getSource() : Block{
		return $this->source;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
