<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;

class AnvilDamagePacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::ANVIL_DAMAGE_PACKET;

	private $x;
	private $y;
	private $z;
	private $damageAmount;

	public static function create(int $x, int $y, int $z, int $damageAmount) : self{
		$result = new self;
		[$result->x, $result->y, $result->z] = [$x, $y, $z];
		$result->damageAmount = $damageAmount;
		return $result;
	}

	public function getDamageAmount() : int{
		return $this->damageAmount;
	}

	public function getX() : int{
		return $this->x;
	}

	public function getY() : int{
		return $this->y;
	}

	public function getZ() : int{
		return $this->z;
	}

	protected function decodePayload() : void{
		$this->damageAmount = $this->getByte();
		$this->getBlockPosition($this->x, $this->y, $this->z);
	}

	protected function encodePayload() : void{
        $this->putByte($this->damageAmount);
		$this->putBlockPosition($this->x, $this->y, $this->z);
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleAnvilDamage($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
