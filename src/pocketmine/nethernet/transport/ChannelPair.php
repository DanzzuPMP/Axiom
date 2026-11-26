<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\nethernet\transport;

use pocketmine\nethernet\protocol\Reliability;

final class ChannelPair{

	public function __construct(
		public readonly MessageChannel $reliable,
		public readonly MessageChannel $unreliable
	){}

	public function get(Reliability $reliability) : MessageChannel{
		return match($reliability){
			Reliability::RELIABLE => $this->reliable,
			Reliability::UNRELIABLE => $this->unreliable
		};
	}

	public function all() : array{
		return [$this->reliable, $this->unreliable];
	}
}
