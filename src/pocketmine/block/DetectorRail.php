<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\block;

class DetectorRail extends RedstoneRail{

	protected $id = self::DETECTOR_RAIL;

	public function getName() : string{
		return "Detector Rail";
	}

	
}

/* Based on PocketMine-MP (LGPL-3.0) */
