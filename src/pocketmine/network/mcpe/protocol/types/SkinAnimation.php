<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol\types;

class SkinAnimation{

	public const TYPE_HEAD = 1;
	public const TYPE_BODY_32 = 2;
	public const TYPE_BODY_64 = 3;

	public const EXPRESSION_LINEAR = 0; 
	public const EXPRESSION_BLINKING = 1;

	private $image;
	private $type;
	private $frames;
	private $expressionType;

	public function __construct(SkinImage $image, int $type, float $frames, int $expressionType){
		$this->image = $image;
		$this->type = $type;
		$this->frames = $frames;
		$this->expressionType = $expressionType;
	}

	public function getImage() : SkinImage{
		return $this->image;
	}

	public function getType() : int{
		return $this->type;
	}

	public function getFrames() : float{
		return $this->frames;
	}

	public function getExpressionType() : int{ return $this->expressionType; }
}

/* Based on PocketMine-MP (LGPL-3.0) */
