<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\event\player;

use pocketmine\event\Cancellable;
use pocketmine\Player;

class PlayerTransferEvent extends PlayerEvent implements Cancellable{
	protected $address;
	protected $port = 19132;
	protected $message;

	public function __construct(Player $player, string $address, int $port, string $message){
		$this->player = $player;
		$this->address = $address;
		$this->port = $port;
		$this->message = $message;
	}

	public function getAddress() : string{
		return $this->address;
	}

	public function setAddress(string $address) : void{
		$this->address = $address;
	}

	public function getPort() : int{
		return $this->port;
	}

	public function setPort(int $port) : void{
		$this->port = $port;
	}

	public function getMessage() : string{
		return $this->message;
	}

	public function setMessage(string $message) : void{
		$this->message = $message;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
