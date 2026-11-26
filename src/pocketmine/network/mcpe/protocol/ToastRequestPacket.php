<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;

class ToastRequestPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::TOAST_REQUEST_PACKET;

	private string $title;
	private string $body;

	public static function create(string $title, string $body) : self{
		$result = new self;
		$result->title = $title;
		$result->body = $body;
		return $result;
	}

	public function getTitle() : string{ return $this->title; }

	public function getBody() : string{ return $this->body; }

	protected function decodePayload(){
		$this->title = $this->getString();
		$this->body = $this->getString();
	}

	protected function encodePayload(){
		$this->putString($this->title);
		$this->putString($this->body);
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleToastRequest($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
