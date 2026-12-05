<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\command\defaults;

use Axiom\Security\ShieldManager;
use pocketmine\command\CommandSender;
use pocketmine\utils\TextFormat;
use function count;
use function implode;
use function in_array;
use function max;
use function strtolower;
use function strtoupper;

class ShieldCommand extends VanillaCommand{

	public function __construct(string $name){
		parent::__construct(
			$name,
			"Manage Axiom Anti-DDoS & Anti-McBot protection",
			"/$name [status|reload|on|off|ddos <on|off>|mcbot <on|off>|level <off|low|medium|high|strict>|log <on|off>|block <ip> [sec]|unblock <ip>|whitelist <add|remove|list> [ip]|clear]"
		);
		$this->setPermission("pocketmine.command.op");
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args){
		if(!$this->testPermission($sender)){
			return true;
		}

		$shield = ShieldManager::getInstance();
		if($shield === null){
			$sender->sendMessage(TextFormat::RED . "Axiom Anti-DDoS is not initialized.");
			return true;
		}

		$sub = isset($args[0]) ? strtolower($args[0]) : "status";
		if($sub === "status" || $sub === "info"){
			$snap = $shield->getStatusSnapshot();
			$m = $snap["metrics"];
			$p = $snap["policy"];
			$stateText = $snap["enabled"] ? TextFormat::GREEN . "ENABLED" : TextFormat::RED . "DISABLED";
			$ddosText = $snap["ddosEnabled"] ? TextFormat::GREEN . "ON" : TextFormat::RED . "OFF";
			$mcbotText = $snap["mcbotEnabled"] ? TextFormat::GREEN . "ON" : TextFormat::RED . "OFF";
			$surgeText = $snap["surgeActive"] ? TextFormat::RED . "ENGAGED" : TextFormat::GREEN . "IDLE";
			$logText = $snap["attackLog"] ? TextFormat::GREEN . "ON" : TextFormat::RED . "OFF";
			$modeText = strtoupper((string) ($snap["controlMode"] ?? "both"));

			$sender->sendMessage(TextFormat::AQUA . "Axiom Shield Protection");
			$sender->sendMessage(
				" " . TextFormat::GRAY . "Status    " . TextFormat::DARK_GRAY . "> " . $stateText .
				TextFormat::GRAY . " (Level: " . TextFormat::AQUA . strtoupper((string) $snap["level"]) .
				TextFormat::GRAY . ", Mode: " . TextFormat::YELLOW . $modeText .
				TextFormat::GRAY . ", Surge: " . $surgeText . TextFormat::GRAY . ")"
			);
			$sender->sendMessage(
				" " . TextFormat::GRAY . "Modules   " . TextFormat::DARK_GRAY . "> " .
				TextFormat::GRAY . "DDoS: " . $ddosText .
				TextFormat::DARK_GRAY . " | " . TextFormat::GRAY . "McBot: " . $mcbotText .
				TextFormat::DARK_GRAY . " | " . TextFormat::GRAY . "AttackLog: " . $logText
			);
			$sender->sendMessage(
				" " . TextFormat::GRAY . "Network   " . TextFormat::DARK_GRAY . "> " .
				TextFormat::GRAY . "Blocked: " . TextFormat::WHITE . $snap["blockedCount"] .
				TextFormat::DARK_GRAY . " | " . TextFormat::GRAY . "Trusted: " . TextFormat::WHITE . $snap["trustedCount"] .
				TextFormat::DARK_GRAY . " | " . TextFormat::GRAY . "Whitelist: " . TextFormat::WHITE . $snap["whitelistCount"]
			);
			$sender->sendMessage(
				" " . TextFormat::GRAY . "Limits    " . TextFormat::DARK_GRAY . "> " . TextFormat::WHITE .
				"UDP: " . $p["udpPacketLimit"] . "/s, " .
				"Java: " . $p["javaPacketsPerSec"] . "/s, " .
				"HTTP: " . $p["httpConnPerIp"] . "/IP, " .
				"Login: " . $p["loginPerIpPer30s"] . "/30s, " .
				"Surge: " . $p["globalSurgePer5s"] . "/5s, " .
				"Ban: " . $snap["blockSeconds"] . "s"
			);
			$sender->sendMessage(
				" " . TextFormat::GRAY . "Mitigated " . TextFormat::DARK_GRAY . "> " . TextFormat::WHITE .
				"UDP: " . $m["mitigated_udp"] .
				" | Java: " . $m["mitigated_java"] .
				" | HTTP: " . $m["mitigated_http"] .
				" | Query: " . $m["mitigated_query"] .
				" | McBot: " . $m["mitigated_mcbot"] .
				" | AutoBans: " . $m["auto_blocks"]
			);
			if($snap["logPath"] !== ""){
				$sender->sendMessage(" " . TextFormat::GRAY . "Log File  " . TextFormat::DARK_GRAY . "> " . TextFormat::WHITE . $snap["logPath"]);
			}
			return true;
		}

		if($sub === "reload"){
			$sender->getServer()->reloadAdvancedConfig();
			$sender->sendMessage(
				TextFormat::GREEN . "Reloaded Axiom Shield from axiom.yml (" .
				"Mode: " . strtoupper($shield->getControlMode()) .
				", Level: " . strtoupper($shield->getLevel()) .
				", DDoS: " . ($shield->isDdosEnabled() ? "ON" : "OFF") .
				", McBot: " . ($shield->isMcbotEnabled() ? "ON" : "OFF") . ")."
			);
			return true;
		}

		if(!$shield->allowsCommandControl()){
			$sender->sendMessage(TextFormat::YELLOW . "Axiom Shield is in CONFIG mode (managed via axiom.yml). Edit axiom.yml and use /$commandLabel reload or /$commandLabel status.");
			return true;
		}

		if($sub === "on" || $sub === "enable" || $sub === "1" || $sub === "true"){
			$shield->setEnabled(true, true);
			$sender->sendMessage(TextFormat::GREEN . "Axiom Anti-DDoS & Anti-McBot ENABLED (Level: " . strtoupper($shield->getLevel()) . ").");
			return true;
		}

		if($sub === "off" || $sub === "disable" || $sub === "0" || $sub === "false"){
			$shield->setEnabled(false, true);
			$sender->sendMessage(TextFormat::RED . "Axiom Anti-DDoS & Anti-McBot DISABLED.");
			return true;
		}

		if(($sub === "ddos" || $sub === "antiddos") && isset($args[1])){
			$val = strtolower($args[1]);
			$on = $val === "on" || $val === "1" || $val === "true" || $val === "enable";
			$shield->setDdosEnabled($on, true);
			$sender->sendMessage(($on ? TextFormat::GREEN : TextFormat::RED) . "Axiom Anti-DDoS " . ($on ? "ENABLED" : "DISABLED") . " (saved to axiom.yml).");
			return true;
		}

		if(($sub === "mcbot" || $sub === "antimcbot" || $sub === "bot") && isset($args[1])){
			$val = strtolower($args[1]);
			$on = $val === "on" || $val === "1" || $val === "true" || $val === "enable";
			$shield->setMcbotEnabled($on, true);
			$sender->sendMessage(($on ? TextFormat::GREEN : TextFormat::RED) . "Axiom Anti-McBot " . ($on ? "ENABLED" : "DISABLED") . " (saved to axiom.yml).");
			return true;
		}

		if($sub === "level" && isset($args[1])){
			$rawLvl = strtolower($args[1]);
			if(!in_array($rawLvl, ["off", "low", "medium", "high", "strict", "0", "1", "2", "3", "4", "relaxed", "max"], true)){
				$sender->sendMessage(TextFormat::RED . "Invalid level. Choose: off, low, medium, high, strict");
				return true;
			}
			$shield->setLevel($rawLvl, true);
			if($shield->isEnabled()){
				$sender->sendMessage(TextFormat::GREEN . "Axiom Anti-DDoS level set to " . TextFormat::AQUA . strtoupper($shield->getLevel()) . TextFormat::GREEN . " (saved to axiom.yml).");
			}else{
				$sender->sendMessage(TextFormat::YELLOW . "Axiom Anti-DDoS set to OFF (saved to axiom.yml).");
			}
			return true;
		}

		if($sub === "log" && isset($args[1])){
			$val = strtolower($args[1]);
			$on = $val === "on" || $val === "1" || $val === "true" || $val === "enable";
			$shield->setAttackLogEnabled($on, true);
			$sender->sendMessage(TextFormat::GREEN . "Anti-DDoS attack logging " . ($on ? "ENABLED" : "DISABLED") . ($on && $shield->getLogPath() !== "" ? " (" . $shield->getLogPath() . ")" : "") . ".");
			return true;
		}

		if($sub === "block" && isset($args[1])){
			$ip = $args[1];
			$sec = isset($args[2]) ? max(1, (int) $args[2]) : $shield->getBlockSeconds();
			if($shield->blockIp($ip, $sec, "MANUAL_CMD")){
				$sender->sendMessage(TextFormat::YELLOW . "Blocked IP $ip for {$sec}s.");
			}else{
				$sender->sendMessage(TextFormat::RED . "Cannot block $ip (whitelisted or invalid).");
			}
			return true;
		}

		if($sub === "unblock" && isset($args[1])){
			$had = $shield->unblockIp($args[1]);
			$sender->sendMessage($had ? (TextFormat::GREEN . "Unblocked {$args[1]}.") : (TextFormat::YELLOW . "{$args[1]} was not in active blocklist; transport unblock synced."));
			return true;
		}

		if($sub === "clear"){
			$cleared = $shield->clearBlocks();
			$sender->sendMessage(TextFormat::GREEN . "Cleared $cleared active Anti-DDoS IP block(s).");
			return true;
		}

		if($sub === "whitelist" || $sub === "wl"){
			$action = isset($args[1]) ? strtolower($args[1]) : "list";
			if($action === "list"){
				$sender->sendMessage(TextFormat::GRAY . "Anti-DDoS Whitelist (" . count($shield->getWhitelist()) . "): " . TextFormat::WHITE . implode(", ", $shield->getWhitelist()));
				return true;
			}
			if($action === "add" && isset($args[2])){
				$shield->addWhitelist($args[2], true);
				$sender->sendMessage(TextFormat::GREEN . "Added {$args[2]} to Anti-DDoS whitelist.");
				return true;
			}
			if(($action === "remove" || $action === "del" || $action === "rm") && isset($args[2])){
				$ok = $shield->removeWhitelist($args[2], true);
				$sender->sendMessage($ok ? (TextFormat::YELLOW . "Removed {$args[2]} from whitelist.") : (TextFormat::RED . "{$args[2]} not found in whitelist."));
				return true;
			}
		}

		$sender->sendMessage(TextFormat::RED . "Usage: " . $this->getUsage());
		return true;
	}
}
