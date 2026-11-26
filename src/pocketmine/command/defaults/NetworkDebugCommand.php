<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\command\defaults;

use pocketmine\command\CommandSender;
use pocketmine\network\NetworkDebugger;
use pocketmine\utils\TextFormat;
use function count;
use function strtolower;

class NetworkDebugCommand extends VanillaCommand{

	public function __construct(string $name){
		parent::__construct(
			$name,
			"Toggle or view network debugging state and log file",
			"/$name [on|off]"
		);
		$this->setPermission("pocketmine.command.op");
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args){
		if(!$this->testPermission($sender)){
			return true;
		}

		if(count($args) === 0){
			$state = NetworkDebugger::isEnabled() ? TextFormat::GREEN . "ON" : TextFormat::RED . "OFF";
			$sender->sendMessage(TextFormat::YELLOW . "Network Debugger is currently: " . $state);
			$sender->sendMessage(TextFormat::GRAY . "Active log path: " . TextFormat::WHITE . NetworkDebugger::getLogPath());
			$sender->sendMessage(TextFormat::GRAY . "Use " . TextFormat::YELLOW . "/$commandLabel on" . TextFormat::GRAY . " or " . TextFormat::YELLOW . "/$commandLabel off" . TextFormat::GRAY . " to change.");
			return true;
		}

		$sub = strtolower($args[0]);
		if($sub === "on" || $sub === "1" || $sub === "enable" || $sub === "true"){
			NetworkDebugger::setEnabled(true);
			$sender->sendMessage(TextFormat::GREEN . "Network Debugger has been ENABLED.");
			$sender->sendMessage(TextFormat::GRAY . "Logging all packet activity to: " . TextFormat::WHITE . NetworkDebugger::getLogPath());
		}elseif($sub === "off" || $sub === "0" || $sub === "disable" || $sub === "false"){
			NetworkDebugger::setEnabled(false);
			$sender->sendMessage(TextFormat::RED . "Network Debugger has been DISABLED.");
		}else{
			$sender->sendMessage(TextFormat::RED . "Usage: /$commandLabel [on|off]");
		}

		return true;
	}
}
