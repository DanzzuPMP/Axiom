<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol\types;

use InvalidArgumentException;

class SkinImage{

	private $height;
	private $width;
	private $data;

	public function __construct(int $height, int $width, string $data){
		$this->height = $height;
		$this->width = $width;
		$this->data = $data;
	}

	public static function fromLegacy(string $data) : SkinImage{
		switch(strlen($data)){
			case 64 * 32 * 4:
				return new self(64, 32, $data);
			case 64 * 64 * 4:
				return new self(64, 64, $data);
			case 128 * 128 * 4:
				return new self(128, 128, $data);
			case 256 * 128 * 4:
			    return new self(256, 128, $data);
			case 256 * 256 * 4:
			    return new self(256, 256, $data);
		}

		throw new InvalidArgumentException("Unknown size");
	}

	public function getHeight() : int{
		return $this->height;
	}

	public function getWidth() : int{
		return $this->width;
	}

	public function getData() : string{
		return $this->data;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
