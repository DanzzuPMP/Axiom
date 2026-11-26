<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol\types\recipe;

final class MaterialReducerRecipeOutput{

	private $itemId;
	private $count;

	public function __construct(int $itemId, int $count){
		$this->itemId = $itemId;
		$this->count = $count;
	}

	public function getItemId() : int{ return $this->itemId; }

	public function getCount() : int{ return $this->count; }
}

/* Based on PocketMine-MP (LGPL-3.0) */
