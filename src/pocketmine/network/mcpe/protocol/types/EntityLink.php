<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol\types;

class EntityLink{

	public const TYPE_REMOVE = 0;
	public const TYPE_RIDER = 1;
	public const TYPE_PASSENGER = 2;

	public $fromEntityUniqueId;
	public $toEntityUniqueId;
	public $type;
	public $immediate; 
	public $causedByRider;
    public $vehicleAngularVelocity;

	public function __construct(int $fromEntityUniqueId = null, int $toEntityUniqueId = null, int $type = null, bool $immediate = false, bool $causedByRider = false, float $vehicleAngularVelocity = 0.0){
		$this->fromEntityUniqueId = $fromEntityUniqueId;
		$this->toEntityUniqueId = $toEntityUniqueId;
		$this->type = $type;
		$this->immediate = $immediate;
		$this->causedByRider = $causedByRider;
        $this->vehicleAngularVelocity = $vehicleAngularVelocity;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
