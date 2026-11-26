<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;

class PlayerStartItemCooldownPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::PLAYER_START_ITEM_COOLDOWN_PACKET;

	private string $itemCategory;
	private int $cooldownTicks;

	public static function create(string $itemCategory, int $cooldownTicks) : self{
		$result = new self;
		$result->itemCategory = $itemCategory;
		$result->cooldownTicks = $cooldownTicks;
		return $result;
	}

	public function getItemCategory() : string{ return $this->itemCategory; }

	public function getCooldownTicks() : int{ return $this->cooldownTicks; }

	protected function decodePayload(){
		$this->itemCategory = $this->getString();
		$this->cooldownTicks = $this->getVarInt();
	}

	protected function encodePayload(){
		$this->putString($this->itemCategory);
		$this->putVarInt($this->cooldownTicks);
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handlePlayerStartItemCooldown($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
