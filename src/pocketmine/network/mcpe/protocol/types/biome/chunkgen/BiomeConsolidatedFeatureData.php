<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol\types\biome\chunkgen;

use pocketmine\network\mcpe\NetworkBinaryStream;

final class BiomeConsolidatedFeatureData{

	public function __construct(
		private BiomeScatterParamData $scatter,
		private int $feature,
		private int $identifier,
		private int $pass,
		private bool $useInternal
	){}

	public function getScatter() : BiomeScatterParamData{ return $this->scatter; }

	public function getFeature() : int{ return $this->feature; }

	public function getIdentifier() : int{ return $this->identifier; }

	public function getPass() : int{ return $this->pass; }

	public function canUseInternal() : bool{ return $this->useInternal; }

	public static function read(NetworkBinaryStream $in) : self{
		$scatter = BiomeScatterParamData::read($in);
		$feature = $in->getLShort();
		$identifier = $in->getLShort();
		$pass = $in->getUnsignedVarInt();
		$useInternal = $in->getBool();

		return new self(
			$scatter,
			$feature,
			$identifier,
			$pass,
			$useInternal
		);
	}

	public function write(NetworkBinaryStream $out) : void{
		$this->scatter->write($out);
		$out->putLShort($this->feature);
		$out->putLShort($this->identifier);
		$out->putUnsignedVarInt($this->pass);
		$out->putBool($this->useInternal);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
