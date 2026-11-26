<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\item;

use pocketmine\block\Block;
use pocketmine\block\BlockFactory;

class ItemBlock extends Item{
	protected $blockId;

	public function __construct(int $blockId, int $meta = 0, int $itemId = null){
		$this->blockId = $blockId;
		parent::__construct($itemId ?? $blockId, $meta, $this->getBlock()->getName());
	}

	public function getBlock() : Block{
        return BlockFactory::get($this->blockId < 0 ? 255 - $this->blockId : $this->blockId, $this->meta === -1 ? 0 : $this->meta & 0xf);
	}

	public function getVanillaName() : string{
		return $this->getBlock()->getName();
	}

	public function getFuelTime() : int{
		return $this->getBlock()->getFuelTime();
	}

    public function getItemProtocol(int $protocol) : ?Item{
        $blockProtocol = $this->getBlock()->getBlockProtocol($protocol);
        return $blockProtocol?->asItem();
    }
}

/* Based on PocketMine-MP (LGPL-3.0) */
