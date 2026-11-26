<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol\types\entity;

use pocketmine\network\mcpe\NetworkBinaryStream;
use function count;

final class PropertySyncData{
	public function __construct(
		private array $intProperties,
		private array $floatProperties,
	){}

	public function getIntProperties() : array{
		return $this->intProperties;
	}

	public function getFloatProperties() : array{
		return $this->floatProperties;
	}

	public static function read(NetworkBinaryStream $in) : self{
		$intProperties = [];
		$floatProperties = [];

		for($i = 0, $count = $in->getUnsignedVarInt(); $i < $count; ++$i){
			$intProperties[$in->getUnsignedVarInt()] = $in->getVarInt();
		}
		for($i = 0, $count = $in->getUnsignedVarInt(); $i < $count; ++$i){
			$floatProperties[$in->getUnsignedVarInt()] = $in->getLFloat();
		}

		return new self($intProperties, $floatProperties);
	}

	public function write(NetworkBinaryStream $out) : void{
		$out->putUnsignedVarInt(count($this->intProperties));
		foreach($this->intProperties as $key => $value){
			$out->putUnsignedVarInt($key);
			$out->putVarInt($value);
		}
		$out->putUnsignedVarInt(count($this->floatProperties));
		foreach($this->floatProperties as $key => $value){
			$out->putUnsignedVarInt($key);
			$out->putLFloat($value);
		}
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
