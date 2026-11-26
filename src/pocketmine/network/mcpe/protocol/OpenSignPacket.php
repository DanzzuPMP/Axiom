<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;

class OpenSignPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::OPEN_SIGN_PACKET;

	private $x;
	private $y;
	private $z;
	private $front;

	public static function create(int $x, int $y, int $z, bool $front) : self{
		$result = new self;
		$result->x = $x;
		$result->y = $y;
		$result->z = $z;
		$result->front = $front;
		return $result;
	}

	public function getX() : int{ return $this->x; }

	public function getY() : int{ return $this->y; }

	public function getZ() : int{ return $this->z; }

	public function isFront() : bool{ return $this->front; }

	protected function decodePayload(){
		$this->getBlockPosition($this->x, $this->y, $this->z);
		$this->front = $this->getBool();
	}

	protected function encodePayload(){
		$this->putBlockPosition($this->x, $this->y, $this->z);
		$this->putBool($this->front);
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleOpenSign($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
