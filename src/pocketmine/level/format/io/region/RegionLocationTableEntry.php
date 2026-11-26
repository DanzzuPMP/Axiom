<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\level\format\io\region;

use InvalidArgumentException;
use function range;

class RegionLocationTableEntry{

	private $firstSector;
	private $sectorCount;
	private $timestamp;

	public function __construct(int $firstSector, int $sectorCount, int $timestamp){
		if($firstSector < 0){
			throw new InvalidArgumentException("Start sector must be positive, got $firstSector");
		}
		$this->firstSector = $firstSector;
		if($sectorCount < 0 or $sectorCount > 255){
			throw new InvalidArgumentException("Sector count must be in range 0...255, got $sectorCount");
		}
		$this->sectorCount = $sectorCount;
		$this->timestamp = $timestamp;
	}

	public function getFirstSector() : int{
		return $this->firstSector;
	}

	public function getLastSector() : int{
		return $this->firstSector + $this->sectorCount - 1;
	}

	public function getUsedSectors() : array{
		return range($this->getFirstSector(), $this->getLastSector());
	}

	public function getSectorCount() : int{
		return $this->sectorCount;
	}

	public function getTimestamp() : int{
		return $this->timestamp;
	}

	public function isNull() : bool{
		return $this->firstSector === 0 or $this->sectorCount === 0;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
