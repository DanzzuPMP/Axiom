<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\command\defaults;

use Axiom\Brand;
use pocketmine\command\CommandSender;
use pocketmine\lang\TranslationContainer;
use pocketmine\utils\TextFormat;
use function array_slice;
use function count;
use function implode;
use function memory_get_usage;
use function round;
use function strtolower;

class AxiomCommand extends VanillaCommand{

	public function __construct(string $name){
		parent::__construct(
			$name,
			"Manage Axiom Core information, updates, protection, and configuration",
			"/$name <help|info|status|update|anti|reload|credits>"
		);
		$this->setPermission("pocketmine.command.version");
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args){
		if(!$this->testPermission($sender)){
			return true;
		}

		$sub = isset($args[0]) ? strtolower($args[0]) : "help";
		$rest = array_slice($args, 1);

		switch($sub){
			case "help":
			case "?":
				$server = $sender->getServer();
				$sender->sendMessage(TextFormat::AQUA . Brand::NAME . " " . TextFormat::WHITE . $server->getPocketMineVersion() . TextFormat::DARK_GRAY . " (" . Brand::WEBSITE . ")");
				$sender->sendMessage(" " . TextFormat::YELLOW . "/$commandLabel info" . TextFormat::DARK_GRAY . " > " . TextFormat::GRAY . "Engine version, supported editions & protocol");
				$sender->sendMessage(" " . TextFormat::YELLOW . "/$commandLabel status" . TextFormat::DARK_GRAY . " > " . TextFormat::GRAY . "Server TPS, players, worlds & memory");
				$sender->sendMessage(" " . TextFormat::YELLOW . "/$commandLabel update [check|download|apply]" . TextFormat::DARK_GRAY . " > " . TextFormat::GRAY . "Check/stage Axiom updates");
				$sender->sendMessage(" " . TextFormat::YELLOW . "/$commandLabel anti [status|level|...]" . TextFormat::DARK_GRAY . " > " . TextFormat::GRAY . "Anti-DDoS & Anti-McBot management");
				$sender->sendMessage(" " . TextFormat::YELLOW . "/$commandLabel reload" . TextFormat::DARK_GRAY . " > " . TextFormat::GRAY . "Reload axiom.yml settings");
				$sender->sendMessage(" " . TextFormat::YELLOW . "/$commandLabel credits" . TextFormat::DARK_GRAY . " > " . TextFormat::GRAY . "Axiom project credits");
				return true;

			case "info":
			case "version":
			case "ver":
			case "about":
				$cmd = $sender->getServer()->getCommandMap()->getCommand("version");
				if($cmd !== null){
					return $cmd->execute($sender, $commandLabel, $rest);
				}
				return true;

			case "credits":
				$cmd = $sender->getServer()->getCommandMap()->getCommand("credits");
				if($cmd !== null){
					return $cmd->execute($sender, $commandLabel, $rest);
				}
				return true;

			case "status":
				$server = $sender->getServer();
				$online = count($server->getOnlinePlayers());
				$max = $server->getMaxPlayers();
				$worlds = count($server->getLevels());
				$memMb = round(memory_get_usage(true) / 1048576, 1);
				$sender->sendMessage(TextFormat::AQUA . "Axiom Runtime Status");
				$sender->sendMessage(" " . TextFormat::GRAY . "TPS     " . TextFormat::DARK_GRAY . "> " . TextFormat::WHITE . $server->getTicksPerSecond() . " (" . $server->getTickUsage() . "%)");
				$sender->sendMessage(" " . TextFormat::GRAY . "Players " . TextFormat::DARK_GRAY . "> " . TextFormat::WHITE . "$online / $max");
				$sender->sendMessage(" " . TextFormat::GRAY . "Worlds  " . TextFormat::DARK_GRAY . "> " . TextFormat::WHITE . $worlds);
				$sender->sendMessage(" " . TextFormat::GRAY . "Memory  " . TextFormat::DARK_GRAY . "> " . TextFormat::WHITE . $memMb . " MB");
				return true;

			case "update":
			case "checkupdate":
				if(!$sender->hasPermission("pocketmine.command.op")){
					$sender->sendMessage(new TranslationContainer(TextFormat::RED . "%commands.generic.permission"));
					return true;
				}
				$cmd = $sender->getServer()->getCommandMap()->getCommand("axiomupdate");
				if($cmd !== null){
					return $cmd->execute($sender, "axiomupdate", $rest);
				}
				return true;

			case "anti":
			case "shield":
			case "antiddos":
				if(!$sender->hasPermission("pocketmine.command.op")){
					$sender->sendMessage(new TranslationContainer(TextFormat::RED . "%commands.generic.permission"));
					return true;
				}
				$cmd = $sender->getServer()->getCommandMap()->getCommand("anti");
				if($cmd !== null){
					return $cmd->execute($sender, "anti", $rest);
				}
				return true;

			case "reload":
				if(!$sender->hasPermission("pocketmine.command.op")){
					$sender->sendMessage(new TranslationContainer(TextFormat::RED . "%commands.generic.permission"));
					return true;
				}
				$sender->getServer()->reloadAdvancedConfig();
				$sender->sendMessage(TextFormat::GREEN . "[Axiom] Reloaded axiom.yml settings and Shield policy.");
				return true;
		}

		$sender->sendMessage(TextFormat::RED . "Unknown Axiom subcommand '" . implode(" ", $args) . "'. Try /$commandLabel help");
		return true;
	}
}
