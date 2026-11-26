<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;
use pocketmine\network\mcpe\protocol\types\PlayerPermissions;

class RequestPermissionsPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::REQUEST_PERMISSIONS_PACKET;

	public const FLAG_BUILD = 1 << 0;
	public const FLAG_MINE = 1 << 1;
	public const FLAG_DOORS_AND_SWITCHES = 1 << 2;
	public const FLAG_OPEN_CONTAINERS = 1 << 3;
	public const FLAG_ATTACK_PLAYERS = 1 << 4;
	public const FLAG_ATTACK_MOBS = 1 << 5;
	public const FLAG_OPERATOR = 1 << 6;
	public const FLAG_TELEPORT = 1 << 7;

	private int $targetActorUniqueId;
	private int $playerPermission;
	private int $customFlags;

	public static function create(int $targetActorUniqueId, int $playerPermission, int $customFlags) : self{
		$result = new self;
		$result->targetActorUniqueId = $targetActorUniqueId;
		$result->playerPermission = $playerPermission;
		$result->customFlags = $customFlags;
		return $result;
	}

	public function getTargetActorUniqueId() : int{ return $this->targetActorUniqueId; }

	public function getPlayerPermission() : int{ return $this->playerPermission; }

	public function getCustomFlags() : int{ return $this->customFlags; }

	protected function decodePayload(){
		$this->targetActorUniqueId = $this->getLLong();
		$this->playerPermission = $this->getVarInt();
		$this->customFlags = $this->getLShort();
	}

	protected function encodePayload(){
		$this->putLLong($this->targetActorUniqueId);
		$this->putVarInt($this->playerPermission);
		$this->putLShort($this->customFlags);
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleRequestPermissions($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
