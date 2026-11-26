<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol\types\biome\chunkgen;

use pocketmine\network\mcpe\NetworkBinaryStream;

final class BiomeMultinoiseGenRulesData{

	public function __construct(
		private float $temperature,
		private float $humidity,
		private float $altitude,
		private float $weirdness,
		private float $weight,
	){}

	public function getTemperature() : float{ return $this->temperature; }

	public function getHumidity() : float{ return $this->humidity; }

	public function getAltitude() : float{ return $this->altitude; }

	public function getWeirdness() : float{ return $this->weirdness; }

	public function getWeight() : float{ return $this->weight; }

	public static function read(NetworkBinaryStream $in) : self{
		$temperature = $in->getLFloat();
		$humidity = $in->getLFloat();
		$altitude = $in->getLFloat();
		$weirdness = $in->getLFloat();
		$weight = $in->getLFloat();

		return new self(
			$temperature,
			$humidity,
			$altitude,
			$weirdness,
			$weight
		);
	}

	public function write(NetworkBinaryStream $out) : void{
		$out->putLFloat($this->temperature);
		$out->putLFloat($this->humidity);
		$out->putLFloat($this->altitude);
		$out->putLFloat($this->weirdness);
		$out->putLFloat($this->weight);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
