<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\metadata;

use pocketmine\plugin\Plugin;

abstract class MetadataValue{
	private $owningPlugin;

	protected function __construct(Plugin $owningPlugin){
		$this->owningPlugin = $owningPlugin;
	}

	public function getOwningPlugin(){
		return $this->owningPlugin;
	}

	abstract public function value();

	abstract public function invalidate();
}

/* Based on PocketMine-MP (LGPL-3.0) */
