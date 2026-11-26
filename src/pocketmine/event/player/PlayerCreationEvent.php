<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\event\player;

use pocketmine\event\Event;
use pocketmine\network\SourceInterface;
use pocketmine\Player;
use RuntimeException;
use function is_a;

class PlayerCreationEvent extends Event{
	private $interface;
	private $address;
	private $port;

	private $baseClass;
	private $playerClass;

	public function __construct(SourceInterface $interface, $baseClass, $playerClass, string $address, int $port){
		$this->interface = $interface;
		$this->address = $address;
		$this->port = $port;

		if(!is_a($baseClass, Player::class, true)){
			throw new RuntimeException("Base class $baseClass must extend " . Player::class);
		}

		$this->baseClass = $baseClass;

		if(!is_a($playerClass, Player::class, true)){
			throw new RuntimeException("Class $playerClass must extend " . Player::class);
		}

		$this->playerClass = $playerClass;
	}

	public function getInterface() : SourceInterface{
		return $this->interface;
	}

	public function getAddress() : string{
		return $this->address;
	}

	public function getPort() : int{
		return $this->port;
	}

	public function getBaseClass(){
		return $this->baseClass;
	}

	public function setBaseClass($class){
		if(!is_a($class, $this->baseClass, true)){
			throw new RuntimeException("Base class $class must extend " . $this->baseClass);
		}

		$this->baseClass = $class;
	}

	public function getPlayerClass(){
		return $this->playerClass;
	}

	public function setPlayerClass($class){
		if(!is_a($class, $this->baseClass, true)){
			throw new RuntimeException("Class $class must extend " . $this->baseClass);
		}

		$this->playerClass = $class;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
