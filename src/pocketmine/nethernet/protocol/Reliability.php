<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\nethernet\protocol;

enum Reliability{

	case RELIABLE;

	case UNRELIABLE;

	public function getChannelLabel() : string{
		return match($this){
			self::RELIABLE => "ReliableDataChannel",
			self::UNRELIABLE => "UnreliableDataChannel"
		};
	}

	public function isFragmentationSupported() : bool{
		return $this === self::RELIABLE;
	}

	public static function fromChannelLabel(string $label) : ?self{
		foreach(self::cases() as $case){
			if($case->getChannelLabel() === $label){
				return $case;
			}
		}

		return null;
	}
}
