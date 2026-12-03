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
use function max;
use function strtolower;

class NetworkDebugCommand extends VanillaCommand{

	public function __construct(string $name){
		parent::__construct(
			$name,
			"Configure network/server deep & HEX packet debugging",
			"/$name [off|normal|deep|hex|on|hexbytes <n>|raw <on|off>]"
		);
		$this->setPermission("pocketmine.command.op");
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args){
		if(!$this->testPermission($sender)){
			return true;
		}

		if(count($args) === 0){
			$state = NetworkDebugger::isEnabled() ? TextFormat::GREEN . "ON" : TextFormat::RED . "OFF";
			$sender->sendMessage(TextFormat::YELLOW . "Network Debugger: " . $state . TextFormat::GRAY . " (mode=" . TextFormat::AQUA . NetworkDebugger::getMode() . TextFormat::GRAY . ", hex=" . (NetworkDebugger::isHexEnabled() ? TextFormat::GREEN . "ON" : TextFormat::RED . "OFF") . TextFormat::GRAY . ", hexMaxBytes=" . TextFormat::WHITE . NetworkDebugger::getHexMaxBytes() . TextFormat::GRAY . ", rawLog=" . (NetworkDebugger::isRawLogEnabled() ? TextFormat::GREEN . "ON" : TextFormat::RED . "OFF") . TextFormat::GRAY . ")");
			$sender->sendMessage(TextFormat::GRAY . "Debug log path: " . TextFormat::WHITE . (NetworkDebugger::getLogPath() !== "" ? NetworkDebugger::getLogPath() : "<not initialized>"));
			$sender->sendMessage(TextFormat::GRAY . "Usage: " . TextFormat::YELLOW . "/$commandLabel <off|normal|deep|hex|hexbytes <n>|raw <on|off>>");
			return true;
		}

		$sub = strtolower($args[0]);
		if($sub === "on" || $sub === "1" || $sub === "enable" || $sub === "true" || $sub === "normal"){
			NetworkDebugger::setMode(NetworkDebugger::MODE_NORMAL);
			$sender->sendMessage(TextFormat::GREEN . "Network Debugger set to NORMAL mode.");
		}elseif($sub === "deep" || $sub === "detail" || $sub === "detailed"){
			NetworkDebugger::setMode(NetworkDebugger::MODE_DEEP);
			$sender->sendMessage(TextFormat::GREEN . "Network Debugger set to DEEP mode (logging all packets & frames).");
		}elseif($sub === "hex" || $sub === "rawdump" || $sub === "trace"){
			NetworkDebugger::setMode(NetworkDebugger::MODE_HEX);
			$sender->sendMessage(TextFormat::GREEN . "Network Debugger set to HEX mode (logging deep packets + full HEX/ASCII payload dumps).");
		}elseif($sub === "off" || $sub === "0" || $sub === "disable" || $sub === "false"){
			NetworkDebugger::setMode(NetworkDebugger::MODE_OFF);
			$sender->sendMessage(TextFormat::RED . "Network Debugger has been DISABLED.");
		}elseif($sub === "hexbytes" && isset($args[1])){
			$bytes = max(0, (int) $args[1]);
			NetworkDebugger::setHexMaxBytes($bytes);
			$sender->sendMessage(TextFormat::GREEN . "HEX dump max bytes set to " . ($bytes === 0 ? "unlimited" : (string) $bytes) . ".");
		}elseif($sub === "raw" && isset($args[1])){
			$rawOn = strtolower($args[1]) === "on" || $args[1] === "1" || strtolower($args[1]) === "true";
			NetworkDebugger::setRawLog($rawOn);
			$sender->sendMessage(TextFormat::GREEN . "MainLogger *_raw.log mirroring " . ($rawOn ? "ENABLED" : "DISABLED") . ".");
		}else{
			$sender->sendMessage(TextFormat::RED . "Usage: /$commandLabel <off|normal|deep|hex|hexbytes <n>|raw <on|off>>");
			return true;
		}

		if(NetworkDebugger::isEnabled() && NetworkDebugger::getLogPath() !== ""){
			$sender->sendMessage(TextFormat::GRAY . "Active log file: " . TextFormat::WHITE . NetworkDebugger::getLogPath());
		}

		return true;
	}
}
