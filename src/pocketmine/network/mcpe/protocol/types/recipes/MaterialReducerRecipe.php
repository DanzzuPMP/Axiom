<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol\types\recipe;

final class MaterialReducerRecipe{

	private $inputItemId;
	private $inputItemMeta;
	private $outputs;

	public function __construct(int $inputItemId, int $inputItemMeta, array $outputs){
		$this->inputItemId = $inputItemId;
		$this->inputItemMeta = $inputItemMeta;
		$this->outputs = $outputs;
	}

	public function getInputItemId() : int{ return $this->inputItemId; }

	public function getInputItemMeta() : int{ return $this->inputItemMeta; }

	public function getOutputs() : array{ return $this->outputs; }
}

/* Based on PocketMine-MP (LGPL-3.0) */
