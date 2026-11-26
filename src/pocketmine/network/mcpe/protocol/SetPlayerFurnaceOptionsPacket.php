<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;

class SetPlayerFurnaceOptionsPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::SET_PLAYER_FURNACE_OPTIONS_PACKET;

	public int $furnaceType = 0;
	public string $optionsPayload = "";

	protected function decodePayload() : void{
		if(!$this->feof()){
			$this->furnaceType = $this->getByte();
		}
		$this->optionsPayload = $this->getRemaining();
	}

	protected function encodePayload() : void{
		$this->putByte($this->furnaceType);
		$this->put($this->optionsPayload);
	}

	public function mustBeDecoded() : bool{
		return true;
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleSetPlayerFurnaceOptions($this);
	}
}
