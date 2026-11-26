<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;

class SettingsCommandPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::SETTINGS_COMMAND_PACKET;

	private $command;
	private $suppressOutput;

	public static function create(string $command, bool $suppressOutput) : self{
		$result = new self;
		$result->command = $command;
		$result->suppressOutput = $suppressOutput;
		return $result;
	}

	public function getCommand() : string{
		return $this->command;
	}

	public function getSuppressOutput() : bool{
		return $this->suppressOutput;
	}

	protected function decodePayload() : void{
		$this->command = $this->getString();
		$this->suppressOutput = $this->getBool();
	}

	protected function encodePayload() : void{
		$this->putString($this->command);
        $this->putBool($this->suppressOutput);
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleSettingsCommand($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
