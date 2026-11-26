<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\event\block;

use InvalidArgumentException;
use pocketmine\block\Block;
use pocketmine\event\Cancellable;
use pocketmine\Player;
use function count;

class SignChangeEvent extends BlockEvent implements Cancellable{
	private $player;
	private $lines = [];

	public function __construct(Block $theBlock, Player $thePlayer, array $theLines){
		parent::__construct($theBlock);
		$this->player = $thePlayer;
		$this->setLines($theLines);
	}

	public function getPlayer() : Player{
		return $this->player;
	}

	public function getLines() : array{
		return $this->lines;
	}

	public function getLine(int $index) : string{
		if($index < 0 or $index > 3){
			throw new InvalidArgumentException("Index must be in the range 0-3!");
		}

		return $this->lines[$index];
	}

	public function setLines(array $lines) : void{
		if(count($lines) !== 4){
			throw new InvalidArgumentException("Array size must be 4!");
		}
		$this->lines = $lines;
	}

	public function setLine(int $index, string $line) : void{
		if($index < 0 or $index > 3){
			throw new InvalidArgumentException("Index must be in the range 0-3!");
		}
		$this->lines[$index] = $line;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
