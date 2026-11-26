<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol\types\biome\chunkgen;

use pocketmine\network\mcpe\NetworkBinaryStream;
use function count;

final class BiomeCappedSurfaceData{

	public function __construct(
		private array $floorBlocks,
		private array $ceilingBlocks,
		private ?int $seaBlock,
		private ?int $foundationBlock,
		private ?int $beachBlock,
	){}

	public function getFloorBlocks() : array{ return $this->floorBlocks; }

	public function getCeilingBlocks() : array{ return $this->ceilingBlocks; }

	public function getSeaBlock() : ?int{ return $this->seaBlock; }

	public function getFoundationBlock() : ?int{ return $this->foundationBlock; }

	public function getBeachBlock() : ?int{ return $this->beachBlock; }

	public static function read(NetworkBinaryStream $in) : self{
		$floorBlocks = [];
		for($i = 0, $count = $in->getUnsignedVarInt(); $i < $count; ++$i){
			$floorBlocks[] = $in->getLInt();
		}

		$ceilingBlocks = [];
		for($i = 0, $count = $in->getUnsignedVarInt(); $i < $count; ++$i){
			$ceilingBlocks[] = $in->getLInt();
		}

		$seaBlock = $in->readOptional($in->getLInt(...));
		$foundationBlock = $in->readOptional($in->getLInt(...));
		$beachBlock = $in->readOptional($in->getLInt(...));

		return new self(
			$floorBlocks,
			$ceilingBlocks,
			$seaBlock,
			$foundationBlock,
			$beachBlock
		);
	}

	public function write(NetworkBinaryStream $out) : void{
		$out->putUnsignedVarInt(count($this->floorBlocks));
		foreach($this->floorBlocks as $block){
			$out->putLInt($block);
		}

		$out->putUnsignedVarInt(count($this->ceilingBlocks));
		foreach($this->ceilingBlocks as $block){
			$out->putLInt($block);
		}

		$out->writeOptional($this->seaBlock, $out->putLInt(...));
		$out->writeOptional($this->foundationBlock, $out->putLInt(...));
		$out->writeOptional($this->beachBlock, $out->putLInt(...));
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
