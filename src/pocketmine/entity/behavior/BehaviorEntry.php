<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\entity\behavior;

final class BehaviorEntry{
	protected $priority;
	protected $behavior;

	public function __construct(int $priority, Behavior $behavior){
		$this->priority = $priority;
		$this->behavior = $behavior;
	}

	public function getPriority() : int{
		return $this->priority;
	}

	public function getBehavior() : Behavior{
		return $this->behavior;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
