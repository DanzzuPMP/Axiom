<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;

class ServerboundDataDrivenScreenClosedPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::SERVERBOUND_DATA_DRIVEN_SCREEN_CLOSED_PACKET;

	public int $formId = 0;
	public string $closeReason = "";

	protected function decodePayload() : void{
		$this->formId = $this->getLInt();
		$this->closeReason = $this->getString();
	}

	protected function encodePayload() : void{
		$this->putLInt($this->formId);
		$this->putString($this->closeReason);
	}

	public function mustBeDecoded() : bool{
		return true;
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleServerboundDataDrivenScreenClosed($this);
	}
}
