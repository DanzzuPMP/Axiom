<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\command;

use pocketmine\lang\TextContainer;
use function trim;

class RemoteConsoleCommandSender extends ConsoleCommandSender{

	private $messages = "";

	public function sendMessage($message){
		if($message instanceof TextContainer){
			$message = $this->getServer()->getLanguage()->translate($message);
		}else{
			$message = $this->getServer()->getLanguage()->translateString($message);
		}

		$this->messages .= trim($message, "\r\n") . "\n";
	}

	public function getMessage(){
		return $this->messages;
	}

	public function getName() : string{
		return "Rcon";
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
