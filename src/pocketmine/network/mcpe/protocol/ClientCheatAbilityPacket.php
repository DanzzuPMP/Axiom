<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;
use pocketmine\network\mcpe\protocol\types\AbilitiesData;

class ClientCheatAbilityPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::CLIENT_CHEAT_ABILITY_PACKET;

	private AbilitiesData $data;

	public static function create(AbilitiesData $data) : self{
		$result = new self;
		$result->data = $data;
		return $result;
	}

	public function getData() : AbilitiesData{ return $this->data; }

	protected function decodePayload() : void{
		$this->data = AbilitiesData::decode($this);
	}

	protected function encodePayload() : void{
		$this->data->encode($this);
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleClientCheatAbility($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
